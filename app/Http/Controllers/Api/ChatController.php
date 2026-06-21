<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AiConfig;
use App\Models\Conversation;
use App\Models\Dataset;
use App\Models\Message;
use App\Services\AiProviderService;
use App\Services\DatasetAggregator;
use App\Services\RagService;
use App\Services\UsageService;
use App\Support\AiChartExtractor;
use App\Support\DatasetSource;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function __construct(
        private AiProviderService $ai,
        private RagService $rag,
        private UsageService $usage,
        private DatasetAggregator $aggregator,
    ) {}

    public function sendMessage(Request $request)
    {
        $request->validate([
            'dataset_id' => ['required', 'integer', 'exists:datasets,id'],
            'message' => ['required', 'string', 'max:2000'],
            'conversation_id' => ['nullable', 'integer', 'exists:conversations,id'],
        ]);

        $user = $request->user();

        // Enforce monthly AI-query quota before doing any work
        if (! $this->usage->canConsume($user, 'queries')) {
            return $this->usage->deniedResponse($user, 'queries');
        }

        $config = AiConfig::current();
        $dataset = Dataset::where('id', $request->dataset_id)
            ->where('user_id', $user->id)->firstOrFail();

        if ($request->conversation_id) {
            $conversation = Conversation::where('id', $request->conversation_id)
                ->where('user_id', $user->id)->firstOrFail();
            if ($conversation->dataset_id
                && (int) $conversation->dataset_id !== (int) $dataset->id) {
                return response()->json([
                    'message' => 'This conversation is tied to a different dataset. Open the same file or start a new chat.',
                ], 422);
            }
        } else {
            $conversation = Conversation::create([
                'user_id' => $user->id,
                'title' => $this->generateTitle($request->message),
                'provider' => $config->getActiveProvider(),
                'dataset_name' => $dataset->name,
                'dataset_id' => $dataset->id,
            ]);
        }

        Message::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => $request->message,
        ]);

        // Bounded so the whole request stays under free-tier token-per-minute caps.
        $history = Message::openAiThread($conversation->id, 10);
        ['context' => $context,
            'meta' => $ragMeta] = $this->buildDatasetContext($dataset, $request->message);
        $priorContext = $request->conversation_id ? '' : $this->buildPriorContext($dataset, $conversation->id, $user->id);
        $systemPrompt = $this->ai->buildDataAnalystSystemPrompt($dataset->name, $context, $priorContext);

        try {
            $result = $this->ai->chatWithPrompt($history, $systemPrompt);
        } catch (\Exception $e) {
            return response()->json(['message' => 'AI service error: '.$e->getMessage()], 503);
        }

        $aiContent = $result['content'];
        $aiMeta = $this->parseExplainTag($aiContent);
        $explainability = array_merge($ragMeta, $aiMeta);

        $assistantMessage = Message::create([
            'conversation_id' => $conversation->id,
            'role' => 'assistant',
            'content' => $aiContent,
            'tokens_used' => $result['tokens'],
            'model' => $result['model'] ?? null,
            'metadata' => $explainability,
        ]);

        // Count this AI query against the user's monthly quota
        $this->usage->record($user, 'query');

        // Split prose from any chart spec, then compute the chart's real numbers
        // server-side so the graph reflects the full dataset, not a guess.
        $split = AiChartExtractor::split($aiContent);
        $chart = $this->resolveChart($split['chart'], $dataset);

        $response = [
            'conversation_id' => $conversation->id,
            'message' => [
                'id' => $assistantMessage->id,
                'role' => 'assistant',
                'content' => $split['text'],
                'chart' => $chart,
                'provider' => $result['provider'],
                'model' => $result['model'] ?? null,
                'tokens' => $result['tokens'],
                'created_at' => $assistantMessage->created_at->toISOString(),
                'explainability' => $explainability,
            ],
        ];

        // Tell the mobile app when a fallback happened (so it can show a subtle notice)
        if (! empty($result['fallback'])) {
            $response['fallback'] = true;
            $response['fallback_provider'] = $result['provider'];
        }

        return response()->json($response);
    }

    public function conversations(Request $request)
    {
        $conversations = Conversation::where('user_id', $request->user()->id)
            ->with(['messages' => fn ($q) => $q->latest()->limit(1), 'dataset'])
            ->latest()->paginate(50);

        return response()->json([
            'data' => $conversations->map(fn ($c) => [
                'id' => $c->id,
                'title' => $c->title,
                'provider' => $c->provider,
                'dataset_name' => $c->dataset_name,
                'dataset_id' => $c->dataset_id,
                'dataset_type' => $c->dataset?->type,
                'last_message' => $c->messages->first()?->content,
                'created_at' => $c->created_at->toISOString(),
            ]),
            'total' => $conversations->total(),
        ]);
    }

    public function getConversation(Request $request, int $id)
    {
        $conversation = Conversation::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->with('messages', 'dataset')
            ->firstOrFail();

        return response()->json([
            'conversation' => [
                'id' => $conversation->id,
                'title' => $conversation->title,
                'provider' => $conversation->provider,
                'dataset_name' => $conversation->dataset_name,
                'dataset_id' => $conversation->dataset_id,
                'created_at' => $conversation->created_at->toISOString(),
                'messages' => $conversation->messages->map(function ($m) use ($conversation) {
                    // Assistant messages may carry an embedded chart spec; split it
                    // and recompute the chart from the dataset so resumed chats show
                    // clean text + an accurate, structured chart.
                    $split = $m->role === 'assistant'
                        ? AiChartExtractor::split($m->content)
                        : ['text' => $m->content, 'chart' => null];

                    return [
                        'id' => $m->id,
                        'role' => $m->role,
                        'content' => $split['text'],
                        'chart' => $this->resolveChart($split['chart'], $conversation->dataset),
                        'model' => $m->model,
                        'tokens' => $m->tokens_used,
                        'explainability' => $m->metadata,
                        'created_at' => $m->created_at->toISOString(),
                    ];
                }),
            ],
        ]);
    }

    public function deleteConversation(Request $request, int $id)
    {
        Conversation::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail()->delete();

        return response()->json(['message' => 'Conversation deleted.']);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /**
     * Turn the AI's chart hint into a render-ready chart.
     *
     * Preferred form is a spec — {type,title,x,y,agg} — naming the columns to
     * chart; we compute the real series from the dataset so the numbers are
     * correct. A computable spec that doesn't resolve (bad columns / no data)
     * returns null, because a missing chart beats a fake one. Older "baked"
     * charts (labels + data already filled in) are passed through unchanged.
     */
    private function resolveChart(?array $chart, ?Dataset $dataset): ?array
    {
        if (! is_array($chart)) {
            return null;
        }

        $type = in_array($chart['type'] ?? 'bar', ['bar', 'line', 'pie'], true)
            ? $chart['type'] : 'bar';
        $title = trim((string) ($chart['title'] ?? ''));

        $isSpec = isset($chart['x']) || isset($chart['agg']);
        if ($isSpec) {
            if (! $dataset) {
                return null;
            }
            $source = DatasetSource::for($dataset);
            $x = trim((string) ($chart['x'] ?? ''));
            $y = isset($chart['y']) && trim((string) $chart['y']) !== ''
                ? trim((string) $chart['y']) : null;
            $agg = strtolower((string) ($chart['agg'] ?? 'sum'));

            $series = $source->isUsable() && $x !== ''
                ? $this->aggregator->groupBy($source, $x, $y, $agg)
                : null;

            if ($series === null) {
                return null;
            }

            return [
                'type' => $type,
                'title' => $title !== '' ? $title
                    : ucfirst($agg).' of '.($y ?? 'rows').' by '.$x,
                'labels' => $series['labels'],
                'datasets' => [
                    ['label' => $y ?? ucfirst($agg), 'data' => $series['values']],
                ],
            ];
        }

        // Legacy baked chart — keep only if it actually carries data.
        if (isset($chart['labels']) && (isset($chart['datasets']) || isset($chart['data']))) {
            return $chart;
        }

        return null;
    }

    /** @return array{context: string, meta: array} */
    private function buildDatasetContext(Dataset $dataset, string $question): array
    {
        // One accurate path for every dataset: file uploads stream the whole
        // file; remote sources (Firebase/API/Sheets/MySQL) use their stored rows.
        $source = DatasetSource::for($dataset);
        if ($source->isUsable()) {
            return $this->rag->buildContext($source, $question);
        }

        return [
            'context' => "Dataset: {$dataset->name} ({$dataset->type}), {$dataset->records} records.",
            'meta' => [
                'source' => 'metadata_only',
                'total_rows' => $dataset->records ?? 0,
                'rows_matched' => 0,
                'rows_sampled' => 0,
                'columns_in_context' => [],
                'context_truncated' => false,
                'coverage_pct' => 0,
            ],
        ];
    }

    /**
     * Strips [EXPLAIN: ...] tag from AI response and returns parsed values.
     * Modifies $content in-place (tag removed). Returns empty array if tag absent.
     */
    private function parseExplainTag(string &$content): array
    {
        if (! preg_match('/\[EXPLAIN:\s*([^\]]+)\]/i', $content, $matches)) {
            return [];
        }

        $content = trim(preg_replace('/\[EXPLAIN:\s*[^\]]+\]/i', '', $content));

        $aiMeta = [];
        foreach (explode(',', $matches[1]) as $pair) {
            $parts = explode('=', trim($pair), 2);
            if (count($parts) !== 2) {
                continue;
            }
            [$key, $val] = [strtolower(trim($parts[0])), trim($parts[1])];

            match ($key) {
                'confidence' => $aiMeta['confidence'] = in_array($val, ['high', 'medium', 'low']) ? $val : null,
                'columns' => $aiMeta['columns_referenced'] = array_values(array_filter(explode('|', $val))),
                'type' => $aiMeta['analysis_type'] = $val,
                default => null,
            };
        }

        return $aiMeta;
    }

    private function buildPriorContext(Dataset $dataset, int $currentConversationId, int $userId): string
    {
        $prior = Conversation::where('dataset_id', $dataset->id)
            ->where('user_id', $userId)
            ->where('id', '!=', $currentConversationId)
            ->latest()
            ->limit(3)
            ->get();

        if ($prior->count() < 2) {
            return '';
        }

        $blocks = [];
        foreach ($prior as $conv) {
            if ($dataset->updated_at && $conv->created_at->lt($dataset->updated_at)) {
                continue;
            }

            $messages = Message::where('conversation_id', $conv->id)
                ->where('role', 'assistant')
                ->latest()
                ->limit(2)
                ->get()
                ->reverse();

            if ($messages->isEmpty()) {
                continue;
            }

            $age = $conv->created_at->diffForHumans();
            $snippets = $messages->map(fn ($m) => $this->trimForMemory($m->content))->implode(' ');
            $blocks[] = "[{$age}]: {$snippets}";
        }

        return implode("\n", $blocks);
    }

    private function trimForMemory(string $content): string
    {
        $content = preg_replace('/```chart[\s\S]*?```/i', '', $content);
        $content = trim(preg_replace('/\s+/', ' ', $content));

        return strlen($content) > 600 ? substr($content, 0, 597).'...' : $content;
    }

    private function generateTitle(string $message): string
    {
        return strlen($message) > 50 ? substr($message, 0, 47).'...' : $message;
    }
}
