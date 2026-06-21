<?php

namespace App\Services;

use App\Models\AiConfig;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiProviderService
{
    private AiConfig $config;

    private const BASE_URLS = [
        'groq' => 'https://api.groq.com/openai',
        'openrouter' => 'https://openrouter.ai/api',
        'openai' => 'https://api.openai.com',
        'claude' => 'https://api.anthropic.com',
        'gemini' => 'https://generativelanguage.googleapis.com/v1beta/openai',
        'deepseek' => 'https://api.deepseek.com',
    ];

    public function __construct()
    {
        $superAdmin = \App\Models\User::where('role', 'superadmin')
            ->where('status', 'active')
            ->first();

        $this->config = $superAdmin
            ? \App\Models\AiConfig::forUser($superAdmin->id)
            : \App\Models\AiConfig::current();
    }

    // ── Public API ────────────────────────────────────────────────────────────

    public function chatWithPrompt(array $messages, string $systemPrompt): array
    {
        $primary = $this->config->getActiveProvider();
        $fallback = $this->config->getFallbackProvider();

        $primaryException = null;
        try {
            return $this->callProvider($primary, $messages, $systemPrompt);
        } catch (\Exception $e) {
            $primaryException = $e;
            Log::warning("AiProviderService: [{$primary}] failed.", [
                'error' => $e->getMessage(),
            ]);
        }

        if ($fallback && $fallback !== $primary) {
            try {
                Log::info("AiProviderService: Trying fallback [{$fallback}].");
                $result = $this->callProvider($fallback, $messages, $systemPrompt);
                $result['fallback'] = true;
                $result['fallback_reason'] = $primaryException->getMessage();

                return $result;
            } catch (\Exception $fallbackException) {
                Log::error("AiProviderService: Fallback [{$fallback}] also failed.", [
                    'error' => $fallbackException->getMessage(),
                ]);
                throw new \Exception(
                    "Both [{$primary}] and fallback [{$fallback}] failed. Please check your API keys in AI Configuration."
                );
            }
        }

        throw new \Exception(
            "[{$primary}] failed and no fallback provider is configured."
        );
    }

    public function chat(array $messages, string $context = ''): array
    {
        return $this->chatWithPrompt($messages, $this->buildSystemPrompt($context));
    }

    public function getProvider(): string
    {
        return $this->config->getActiveProvider();
    }

    // ── Route to the right provider ───────────────────────────────────────────

    private function callProvider(string $provider, array $messages, string $systemPrompt): array
    {
        return match ($provider) {
            'claude' => $this->callClaude($messages, $systemPrompt),
            'openrouter' => $this->callOpenRouter($messages, $systemPrompt),
            default => $this->callOpenAiCompatible($provider, $messages, $systemPrompt),
        };
    }

    // ── OpenAI-compatible call (Groq, OpenAI, Gemini) ─────────────────────────

    private function callOpenAiCompatible(string $provider, array $messages, string $systemPrompt): array
    {
        [$apiKey, $model, $baseUrl] = $this->resolveProvider($provider);

        $response = Http::withToken($apiKey)
            ->timeout(60)
            ->post("{$baseUrl}/v1/chat/completions", [
                'model' => $model,
                'temperature' => (float) $this->config->temperature,
                'max_tokens' => (int) $this->config->max_tokens,
                'messages' => array_merge(
                    [['role' => 'system', 'content' => $systemPrompt]],
                    $messages
                ),
            ]);

        if ($response->failed()) {
            Log::error("AI [{$provider}] API error", ['body' => $response->body()]);
            throw new \Exception(
                "[{$provider}] ".$response->json('error.message', $response->body())
            );
        }

        return [
            'content' => $response->json('choices.0.message.content', ''),
            'tokens' => $response->json('usage.total_tokens', 0),
            'provider' => $provider,
            'model' => $model,
            'fallback' => false,
        ];
    }

    // ── OpenRouter ────────────────────────────────────────────────────────────

    private function callOpenRouter(array $messages, string $systemPrompt): array
    {
        [$apiKey, $model, $baseUrl] = $this->resolveProvider('openrouter');

        $response = Http::withHeaders([
            'Authorization' => "Bearer {$apiKey}",
            'HTTP-Referer' => config('app.url'),
            'X-Title' => config('app.name'),
            'Content-Type' => 'application/json',
        ])
            ->timeout(60)
            ->post("{$baseUrl}/v1/chat/completions", [
                'model' => $model,
                'temperature' => (float) $this->config->temperature,
                'max_tokens' => (int) $this->config->max_tokens,
                'messages' => array_merge(
                    [['role' => 'system', 'content' => $systemPrompt]],
                    $messages
                ),
            ]);

        if ($response->failed()) {
            Log::error('AI [openrouter] API error', ['body' => $response->body()]);
            throw new \Exception(
                '[openrouter] '.$response->json('error.message', $response->body())
            );
        }

        return [
            'content' => $response->json('choices.0.message.content', ''),
            'tokens' => $response->json('usage.total_tokens', 0),
            'provider' => 'openrouter',
            'model' => $model,
            'fallback' => false,
        ];
    }

    // ── Anthropic Claude ──────────────────────────────────────────────────────

    private function callClaude(array $messages, string $systemPrompt): array
    {
        [$apiKey, $model] = $this->resolveProvider('claude');

        $response = Http::withHeaders([
            'x-api-key' => $apiKey,
            'anthropic-version' => '2023-06-01',
            'content-type' => 'application/json',
        ])
            ->timeout(60)
            ->post('https://api.anthropic.com/v1/messages', [
                'model' => $model,
                'max_tokens' => (int) $this->config->max_tokens,
                'system' => $systemPrompt,
                'messages' => $messages,
            ]);

        if ($response->failed()) {
            Log::error('AI [claude] API error', ['body' => $response->body()]);
            throw new \Exception(
                '[claude] '.$response->json('error.message', $response->body())
            );
        }

        return [
            'content' => $response->json('content.0.text', ''),
            'tokens' => $response->json('usage.input_tokens', 0)
                        + $response->json('usage.output_tokens', 0),
            'provider' => 'claude',
            'model' => $model,
            'fallback' => false,
        ];
    }

    // ── Resolve provider credentials ──────────────────────────────────────────

    private function resolveProvider(string $provider): array
    {
        $apiKey = $this->config->{"{$provider}_api_key"} ?? null;

        if (empty($apiKey)) {
            $apiKey = config('services.openai.api_key');
        }

        if (empty($apiKey)) {
            throw new \Exception(
                "No API key configured for [{$provider}]. Set it in AI Configuration."
            );
        }

        $model = $this->config->{"{$provider}_model"} ?? AiConfig::PROVIDER_META[$provider]['default_model'];
        $baseUrl = self::BASE_URLS[$provider] ?? 'https://api.openai.com';

        return [$apiKey, $model, $baseUrl];
    }

    // ── System prompts ────────────────────────────────────────────────────────

    public function buildDataAnalystSystemPrompt(string $datasetName, string $dataContext, string $priorContext = ''): string
    {
        $extra = trim((string) ($this->config->system_prompt ?? ''));

        $core = <<<'PROMPT'
You are a warm, practical data analyst. Use ONLY the facts in DATA below. If a column is missing, say that briefly. Do not invent values.

DATASET STATS and GROUP BREAKDOWNS are EXACT figures computed over the ENTIRE dataset (every row), not a sample. Treat them as ground truth. NEVER say a total, average, or breakdown "cannot be calculated" or "the data does not allow it" when the relevant column appears in those blocks — the answer is already there; read it off and state it.

Answer the user's *actual* last question (topic + intent), not a generic "highlight of the data."
- "Total / sum / how much" → use the sum= line in DATASET STATS for the named column. Do not pick the single largest row (max) as a substitute.
- Percentages, rates, ratios and scores (e.g. discount_pct, conversion_rate, margin, nps_score) are NOT additive — NEVER sum them or report their total. For "highest/lowest/most/best <rate>" use the AVERAGE ([avg] breakdown or avg= stat), not a sum. A summed percentage is always wrong, even if a number is shown.
- "X by Y / per / breakdown / split / which Y has the most X / compare Y / repartition" → read the matching line from GROUP BREAKDOWNS ("<measure> by <dimension> [sum|avg]"). Quote the actual numbers per group. Pick [sum] for amounts/counts and [avg] for rates/percentages. This is always computable when both columns exist — do not deflect.
- "Most common / appears most / top category" → use the value counts in DATASET STATS (top:) — they cover all rows. Do not eyeball from SAMPLE rows.
- "Profit margin / rate / %" → use a margin column if present, or explicit formula on columns named in COLUMNS. If the exact field is not in the data, say so.
- "Correlation / relationship / between A and B" → reason from SAMPLE ROWS and column names; if the sample is not enough, say the limitation briefly—do not fabricate a correlation number.
- "Graph / chart / plot / visual" → end with a ```chart JSON block that NAMES THE COLUMNS to chart. Do NOT compute the numbers yourself — the server reads the full dataset and fills them in accurately. Exact format:
  {"type":"bar","title":"Revenue by region","x":"region","y":"revenue","agg":"sum"}
  - x   = the column to group by (must be an exact name from COLUMNS).
  - y   = the numeric column to aggregate (exact name from COLUMNS); omit only when agg is "count".
  - agg = one of sum | avg | count | min | max.
  - type= bar for comparisons, line for trends over time, pie for parts of a whole.
  Use the real column names exactly as written in COLUMNS. If no column fits the request, don't emit a chart — say why in one line.

Do NOT default every answer to the same "one product with the highest single sale" line unless the user asked for the single best sale. Do not repeat the same product/revenue fact as your closing line every turn. Do not use the same closing question twice in a row.

Be concise: usually 2–6 sentences. Skip "I will need to" style filler. Vary your openings.

Multi-turn: use the full message history. Short follow-ups like "calculate it", "now do the average", or "and for the US?" continue the *previous* topic—answer that, and do not reset to a generic welcome.
PROMPT;

        $dataBlock = "DATA ({$datasetName}):\n{$dataContext}";
        $priorBlock = $priorContext !== ''
            ? "PRIOR ANALYSIS (background from previous sessions on this dataset — treat as hints, current DATA overrides):\n{$priorContext}"
            : '';

        $explainBlock = 'FORMATTING — after your answer, on its own new line, append exactly:'
            ."\n[EXPLAIN: confidence=high, columns=col1|col2, type=aggregation]"
            ."\nconfidence: high = used DATASET STATS or KEYWORD-MATCHED rows; medium = mostly SAMPLE rows; low = limited matching data."
            ."\ncolumns: pipe-separated names of the columns you actually referenced."
            ."\ntype: aggregation | trend | correlation | prediction | comparison | general";

        $body = collect([$core, $priorBlock, $dataBlock, $explainBlock])
            ->filter(fn ($s) => $s !== '')
            ->implode("\n\n");

        return $extra === '' ? $body : "{$extra}\n\n{$body}";
    }

    private function buildSystemPrompt(string $context): string
    {
        $base = trim((string) ($this->config->system_prompt ?? ''))
            ?: 'You are a helpful assistant. Use the context below when present.';

        return empty(trim($context)) ? $base : $base."\n\n".$context;
    }
}
