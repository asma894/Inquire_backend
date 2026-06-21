<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Dataset;
use App\Services\AiProviderService;
use Illuminate\Http\Request;

class InsightsController extends Controller
{
    public function __construct(private AiProviderService $ai) {}

    /**
     * GET /api/datasets/{id}/insights
     *
     * Returns a cached AI narrative summary of the dataset.
     * Generated once on first request, then served from DB.
     *
     * Response:
     * {
     *   "summary":    "This dataset contains 5,000 sales records...",
     *   "highlights": ["Revenue peaked in March at $98,000", "EMEA leads with 45% of total sales"],
     *   "cached":     true
     * }
     */
    public function insights(Request $request, int $id)
    {
        $dataset = Dataset::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        if ($dataset->ai_insights) {
            // Self-heal insights cached before the parser was hardened (their
            // summary may still be a raw JSON blob).
            return response()->json(array_merge($this->heal($dataset->ai_insights), ['cached' => true]));
        }

        $analysis = $dataset->cached_analysis;
        if (! $analysis) {
            return response()->json([
                'message' => 'Dataset analysis not ready yet. Try again in a moment.',
            ], 422);
        }

        $prompt = $this->buildInsightsPrompt($dataset->name, $analysis);

        try {
            $result = $this->ai->chatWithPrompt(
                [['role' => 'user', 'content' => 'Generate dataset insights now.']],
                $prompt
            );
        } catch (\Exception $e) {
            return response()->json(['message' => 'AI service error: '.$e->getMessage()], 503);
        }

        $insights = $this->parseInsights($result['content']);
        $dataset->update(['ai_insights' => $insights]);

        return response()->json(array_merge($insights, ['cached' => false]));
    }

    private function buildInsightsPrompt(string $datasetName, array $analysis): string
    {
        $rowCount = $analysis['row_count'] ?? '?';
        $colCount = $analysis['column_count'] ?? '?';
        $columns = implode(', ', $analysis['columns'] ?? []);
        $numCols = implode(', ', $analysis['numeric_cols'] ?? []);

        $statsBlock = '';
        foreach ($analysis['stats'] ?? [] as $col => $s) {
            $statsBlock .= "{$col}: min={$s['min']}, max={$s['max']}, mean={$s['mean']}, sum=".($s['sum'] ?? 'N/A')."\n";
        }

        $corrBlock = '';
        foreach (array_slice($analysis['correlations'] ?? [], 0, 3) as $c) {
            $corrBlock .= "{$c['col_a']} ↔ {$c['col_b']}: r={$c['r']} ({$c['strength']})\n";
        }

        return <<<PROMPT
You are a data analyst. Given the stats below for dataset "{$datasetName}", write a JSON response with exactly two fields:
- "summary": one paragraph (3-5 sentences) describing what this dataset is, its scale, and what story it tells.
- "highlights": an array of 3-5 short bullet strings (max 12 words each) — the most interesting facts.

Rules:
- Use only the numbers provided. Do not invent values.
- Be specific: mention actual column names and real numbers.
- No generic filler like "this dataset contains valuable insights."
- Output raw JSON only. No markdown, no code fences.

DATASET: {$datasetName}
ROWS: {$rowCount} | COLUMNS: {$colCount}
ALL COLUMNS: {$columns}
NUMERIC COLUMNS: {$numCols}

STATS (computed over all {$rowCount} rows):
{$statsBlock}
TOP CORRELATIONS:
{$corrBlock}
PROMPT;
    }

    private function parseInsights(string $content): array
    {
        $decoded = $this->extractJsonObject($content);

        if (is_array($decoded) && isset($decoded['summary'])) {
            $highlights = [];
            foreach ((array) ($decoded['highlights'] ?? []) as $h) {
                if (is_scalar($h) && trim((string) $h) !== '') {
                    $highlights[] = (string) $h;
                }
            }

            return [
                'summary' => trim((string) $decoded['summary']),
                'highlights' => $highlights,
            ];
        }

        // Couldn't parse JSON — show readable prose, never a raw JSON blob.
        $clean = trim(preg_replace('/```[a-z]*|```/i', '', $content));
        if (str_starts_with($clean, '{')) {
            $clean = 'Insights are unavailable for this dataset right now.';
        }

        return ['summary' => $clean, 'highlights' => []];
    }

    /**
     * Decode a JSON object from model output even when it's wrapped in prose or
     * code fences: try a direct decode, then the first balanced {...} block.
     */
    private function extractJsonObject(string $content): ?array
    {
        $direct = json_decode(trim($content), true);
        if (is_array($direct)) {
            return $direct;
        }

        $start = strpos($content, '{');
        while ($start !== false) {
            $depth = 0;
            $len = strlen($content);
            for ($i = $start; $i < $len; $i++) {
                if ($content[$i] === '{') {
                    $depth++;
                } elseif ($content[$i] === '}') {
                    $depth--;
                    if ($depth === 0) {
                        $obj = json_decode(substr($content, $start, $i - $start + 1), true);
                        if (is_array($obj)) {
                            return $obj;
                        }
                        break;
                    }
                }
            }
            $start = strpos($content, '{', $start + 1);
        }

        return null;
    }

    /** Re-parse a cached insight whose summary leaked as raw JSON. */
    private function heal(array $insights): array
    {
        $summary = (string) ($insights['summary'] ?? '');
        if (str_starts_with(ltrim($summary), '{')) {
            $reparsed = $this->parseInsights($summary);
            if (! str_starts_with(ltrim($reparsed['summary']), '{')) {
                return $reparsed;
            }
        }

        return [
            'summary' => $summary,
            'highlights' => array_values((array) ($insights['highlights'] ?? [])),
        ];
    }
}
