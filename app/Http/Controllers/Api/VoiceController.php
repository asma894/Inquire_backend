<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AiConfig;
use App\Models\Conversation;
use App\Models\Dataset;
use App\Models\Message;
use App\Services\AiProviderService;
use App\Services\RagService;
use App\Services\UsageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class VoiceController extends Controller
{
    // Whisper is ONLY available on Groq — this is independent of the current AI provider
    private const WHISPER_URL = 'https://api.groq.com/openai/v1/audio/transcriptions';

    private const WHISPER_MODEL = 'whisper-large-v3';

    public function __construct(
        private AiProviderService $ai,
        private RagService $rag,
        private UsageService $usage,
    ) {}

    /**
     * POST /api/chat/voice
     * Transcribe audio via Groq Whisper, then send to the current AI provider.
     */
    public function transcribeAndChat(Request $request)
    {
        $request->validate([
            'audio' => ['required', 'file', 'max:25600'],
            'dataset_id' => ['required', 'integer', 'exists:datasets,id'],
            'conversation_id' => ['nullable', 'integer'],
            'language' => ['nullable', 'string', 'max:5'],
        ]);

        // Enforce monthly AI-query quota before spending transcription cost
        if (! $this->usage->canConsume($request->user(), 'queries')) {
            return $this->usage->deniedResponse($request->user(), 'queries');
        }

        // 1 — Transcribe via Groq Whisper
        try {
            $text = $this->transcribeWithWhisper(
                $request->file('audio'),
                $request->input('language')
            );
        } catch (\Exception $e) {
            Log::error('Whisper transcription failed', ['error' => $e->getMessage()]);

            return response()->json([
                'message' => 'Voice transcription is currently unavailable. Please type your message instead.',
                'detail' => $e->getMessage(),
            ], 503);
        }

        if (empty(trim($text))) {
            return response()->json([
                'message' => 'Could not transcribe audio. Please speak clearly and try again.',
            ], 422);
        }

        // 2 — Validate dataset ownership
        $user = $request->user();
        $config = AiConfig::current();
        $dataset = Dataset::where('id', $request->dataset_id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        // 3 — Get or create conversation
        if ($request->conversation_id) {
            $conversation = Conversation::where('id', $request->conversation_id)
                ->where('user_id', $user->id)
                ->firstOrFail();
            if ($conversation->dataset_id
                && (int) $conversation->dataset_id !== (int) $dataset->id) {
                return response()->json([
                    'message' => 'This conversation is tied to a different dataset.',
                ], 422);
            }
        } else {
            $conversation = Conversation::create([
                'user_id' => $user->id,
                'title' => $this->generateTitle($text),
                'provider' => $config->provider,
                'dataset_name' => $dataset->name,
                'dataset_id' => $dataset->id,
            ]);
        }

        // 4 — Save user message
        Message::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => $text,
        ]);

        $history = Message::openAiThread($conversation->id, 20);
        ['context' => $context,
            'meta' => $ragMeta] = $this->buildDatasetContext($dataset, $text);
        $systemPrompt = $this->ai->buildDataAnalystSystemPrompt($dataset->name, $context);

        // 5 — Call current AI provider (whatever is configured)
        try {
            $result = $this->ai->chatWithPrompt($history, $systemPrompt);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'AI service error: '.$e->getMessage(),
            ], 503);
        }

        $aiContent = $result['content'];
        $aiMeta = $this->parseExplainTag($aiContent);
        $explainability = array_merge($ragMeta, $aiMeta);

        // 6 — Save AI reply
        $assistantMessage = Message::create([
            'conversation_id' => $conversation->id,
            'role' => 'assistant',
            'content' => $aiContent,
            'tokens_used' => $result['tokens'],
            'model' => $result['model'] ?? null,
            'metadata' => $explainability,
        ]);

        // Count this voice query against the user's monthly quota
        $this->usage->record($user, 'query');

        return response()->json([
            'transcription' => $text,
            'conversation_id' => $conversation->id,
            'message' => [
                'id' => $assistantMessage->id,
                'role' => 'assistant',
                'content' => $aiContent,
                'provider' => $result['provider'],
                'model' => $result['model'] ?? null,
                'tokens' => $result['tokens'],
                'created_at' => $assistantMessage->created_at->toISOString(),
                'explainability' => $explainability,
            ],
        ]);
    }

    /**
     * POST /api/chat/voice/transcribe-only
     * Just transcribes — no AI call.
     */
    public function transcribeOnly(Request $request)
    {
        $request->validate([
            'audio' => ['required', 'file', 'max:25600'],
            'language' => ['nullable', 'string', 'max:5'],
        ]);

        try {
            $text = $this->transcribeWithWhisper(
                $request->file('audio'),
                $request->input('language')
            );
        } catch (\Exception $e) {
            Log::error('Whisper transcribe-only failed', ['error' => $e->getMessage()]);

            return response()->json([
                'message' => 'Voice transcription is currently unavailable. Please type your message instead.',
                'detail' => $e->getMessage(),
            ], 503);
        }

        return response()->json(['text' => $text]);
    }

    // ── Groq Whisper ──────────────────────────────────────────────────────────

    private function transcribeWithWhisper($audioFile, ?string $language): string
    {
        $apiKey = $this->resolveWhisperApiKey();

        $params = ['model' => self::WHISPER_MODEL];
        if ($language) {
            $params['language'] = $language;
        }

        $response = Http::withToken($apiKey)
            ->timeout(30)
            ->attach(
                'file',
                file_get_contents($audioFile->getRealPath()),
                'audio.'.($audioFile->getClientOriginalExtension() ?: 'webm')
            )
            ->post(self::WHISPER_URL, $params);

        if ($response->failed()) {
            $errorMsg = $response->json('error.message', $response->body());
            Log::error('Groq Whisper error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new \Exception("Whisper API error: {$errorMsg}");
        }

        return trim($response->json('text', ''));
    }

    /**
     * Resolve the Groq API key for Whisper.
     *
     * Priority:
     * 1. AiConfig groq_api_key (set in AI Configuration panel)
     * 2. OPENAI_API_KEY env (legacy — when Groq was used as the main provider)
     * 3. Throw a clear error
     */
    private function resolveWhisperApiKey(): string
    {
        // Try the dedicated Groq key from AI config first
        $config = AiConfig::current();
        $groqKey = $config->groq_api_key ?? null;

        if (! empty($groqKey)) {
            return $groqKey;
        }

        // Fall back to env key (works when Groq is/was the main provider)
        $envKey = config('services.openai.api_key');
        if (! empty($envKey)) {
            return $envKey;
        }

        throw new \Exception(
            'No Groq API key found for voice transcription. '
          .'Please add your Groq API key in AI Configuration → Groq API Key.'
        );
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /** @return array{context: string, meta: array} */
    private function buildDatasetContext(Dataset $dataset, string $question): array
    {
        if ($dataset->file_path) {
            $path = Storage::disk('local')->path($dataset->file_path);
            if (file_exists($path)) {
                return $this->rag->getRelevantContextWithMeta($path, $question);
            }
        }

        if (! empty($dataset->preview_columns) && ! empty($dataset->preview_rows)) {
            $cols = implode(' | ', $dataset->preview_columns);
            $rows = collect($dataset->preview_rows)->take(30)
                ->map(fn ($r) => implode(' | ', $r))->implode("\n");
            $previewRows = min(count($dataset->preview_rows), 30);

            return [
                'context' => "Dataset: {$dataset->name}\nType: {$dataset->type}\n"
                           ."Records: {$dataset->records}\n\nColumns: {$cols}\n"
                           .str_repeat('-', 40)."\n".$rows,
                'meta' => [
                    'source' => 'preview',
                    'total_rows' => $dataset->records ?? 0,
                    'rows_matched' => 0,
                    'rows_sampled' => $previewRows,
                    'columns_in_context' => $dataset->preview_columns ?? [],
                    'context_truncated' => false,
                    'coverage_pct' => 0,
                ],
            ];
        }

        return [
            'context' => "Dataset: {$dataset->name} ({$dataset->type}). Records: {$dataset->records}.",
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

    private function generateTitle(string $text): string
    {
        return strlen($text) > 50 ? substr($text, 0, 47).'...' : $text;
    }
}
