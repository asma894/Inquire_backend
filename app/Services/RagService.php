<?php

namespace App\Services;

use App\Support\DatasetSource;

/**
 * Builds the dataset context the AI sees for a question: accurate whole-dataset
 * statistics (via [DatasetAggregator]) plus the rows most relevant to the
 * question (keyword matches) and a representative spread (a reservoir sample),
 * both drawn from the *entire* source rather than just the first slice.
 */
class RagService
{
    // Kept deliberately modest: free-tier providers (Groq) cap at ~12k tokens
    // per minute, so the whole request (context + history + reply) must fit.
    // Exact stats + breakdowns now carry the analysis, so we need fewer raw rows.
    private int $maxContextChars = 14000;

    private int $maxSummaryRows = 5;

    private int $maxMatchRows = 15;

    private int $maxSampleRows = 12;

    /** First/last rows always included, so positional ("last record") questions work. */
    private int $maxEdgeRows = 4;

    public function __construct(private DatasetAggregator $aggregator) {}

    /** Column names + first few rows — used for lightweight previews. */
    public function getDatasetSummary(string $filePath): string
    {
        $source = DatasetSource::file($filePath);
        if (! $source->isUsable()) {
            return '';
        }
        $preview = '';
        $shown = 0;
        foreach ($source->rows() as $row) {
            if ($shown++ >= $this->maxSummaryRows) {
                break;
            }
            $preview .= implode(' | ', array_map('strval', $row))."\n";
        }
        $cols = implode(', ', $source->columns);

        return "COLUMNS: {$cols}\nFIRST {$this->maxSummaryRows} ROWS:\n{$preview}";
    }

    /** @return array{context: string, meta: array} */
    public function getRelevantContextWithMeta(string $filePath, string $question): array
    {
        return $this->buildContext(DatasetSource::file($filePath), $question);
    }

    public function getRelevantContext(string $filePath, string $question): string
    {
        return $this->getRelevantContextWithMeta($filePath, $question)['context'];
    }

    /**
     * The main entry point: stats + keyword-matched rows + a whole-source sample.
     *
     * @return array{context: string, meta: array}
     */
    public function buildContext(DatasetSource $source, string $question): array
    {
        if (! $source->isUsable()) {
            return ['context' => '', 'meta' => $this->meta(0, 0, 0, [], false, true)];
        }

        $columns = $source->columns;
        $profile = $this->aggregator->profile($source);
        $parts = [$this->renderStats($profile)];

        // Exact group-by breakdowns (revenue by region, ARR by year…) so the AI
        // can answer "<measure> by <dimension>" questions instead of refusing.
        $breakdowns = $this->aggregator->breakdowns($source, $profile);
        if ($breakdowns) {
            $parts[] = $this->renderBreakdowns($breakdowns, $profile['total']);
        }

        // One pass over the whole source: collect keyword matches AND a uniform
        // reservoir sample (so the sample represents the entire file, not its head).
        $keywords = $this->extractKeywords($question);
        $matched = [];
        $reservoir = [];
        $head = [];
        $tail = [];
        $seen = 0;

        foreach ($source->rows() as $row) {
            if ($keywords && count($matched) < $this->maxMatchRows) {
                $hay = $this->rowSearchText($columns, $row);
                foreach ($keywords as $kw) {
                    if (str_contains($hay, $kw)) {
                        $matched[] = $row;
                        break;
                    }
                }
            }

            // First N rows (start of dataset) and a rolling buffer of the last N.
            if (count($head) < $this->maxEdgeRows) {
                $head[] = $row;
            }
            $tail[] = $row;
            if (count($tail) > $this->maxEdgeRows) {
                array_shift($tail);
            }

            $seen++;
            if (count($reservoir) < $this->maxSampleRows) {
                $reservoir[] = $row;
            } else {
                $j = random_int(0, $seen - 1);
                if ($j < $this->maxSampleRows) {
                    $reservoir[$j] = $row;
                }
            }
        }

        $headerLine = implode(' | ', $columns);

        // Edge rows are most useful when the dataset is bigger than what the
        // sample/match blocks already cover end-to-end.
        if ($seen > $this->maxEdgeRows * 2) {
            $parts[] = $this->renderRowBlock(
                "FIRST {$this->maxEdgeRows} ROWS (very start of the dataset):",
                $headerLine,
                $head,
            );
            $parts[] = $this->renderRowBlock(
                "LAST {$this->maxEdgeRows} ROWS (very end of the dataset — the most recent / final records):",
                $headerLine,
                $tail,
            );
        }

        if ($matched) {
            $parts[] = $this->renderRowBlock(
                "KEYWORD-MATCHED ROWS (rows mentioning the question's terms):",
                $headerLine,
                $matched,
            );
        }

        if ($reservoir) {
            $parts[] = $this->renderRowBlock(
                'SAMPLE ROWS (a random spread across the whole dataset):',
                $headerLine,
                $reservoir,
            );
        }

        $merged = implode("\n\n", $parts);
        $truncated = strlen($merged) > $this->maxContextChars;
        $context = $truncated
            ? substr($merged, 0, $this->maxContextChars)."\n[...context truncated...]"
            : $merged;

        return [
            'context' => $context,
            'meta' => $this->meta(
                $profile['total'],
                count($matched),
                count($reservoir),
                $columns,
                $truncated,
                $profile['complete'],
            ),
        ];
    }

    // ── Stat rendering ──────────────────────────────────────────────────────

    private function renderStats(array $profile): string
    {
        $scope = $profile['complete'] ? 'all rows' : 'the available sample';
        $lines = ["DATASET STATS — {$profile['total']} rows".
            ($profile['complete'] ? '' : ' (sample only)').':'];

        if (! empty($profile['numeric'])) {
            $lines[] = "Numeric columns (computed over {$scope} — use these for totals/averages, not the sample rows):";
            foreach ($profile['numeric'] as $col => $s) {
                // Drop the sum for rates/percentages/scores — summing them is invalid.
                $head = ($s['additive'] ?? true)
                    ? "sum={$s['sum']}, avg={$s['avg']}"
                    : "avg={$s['avg']} (percentage/rate — do not sum)";
                $lines[] = "  {$col}: {$head}, median={$s['median']}, "
                    ."min={$s['min']}, max={$s['max']} [{$s['count']} values]";
            }
        }

        if (! empty($profile['categorical'])) {
            $lines[] = "Text columns (value counts over {$scope}):";
            foreach ($profile['categorical'] as $col => $c) {
                $top = [];
                foreach ($c['top'] as $value => $n) {
                    $top[] = "{$value} ({$n})";
                }
                $lines[] = "  {$col}: {$c['distinct']} distinct — top: ".implode(', ', $top);
            }
        }

        return implode("\n", $lines);
    }

    /**
     * @param  list<array{measure:string, dimension:string, op:string, series: array<string,float>}>  $breakdowns
     */
    private function renderBreakdowns(array $breakdowns, int $total): string
    {
        $lines = ["GROUP BREAKDOWNS — exact figures computed over all {$total} rows. "
            .'Use these directly to answer "<measure> by <dimension>" questions '
            .'(e.g. revenue by plan, ARR by year). These ARE computed — never say the data does not allow it:'];

        foreach ($breakdowns as $b) {
            $pairs = [];
            foreach ($b['series'] as $label => $value) {
                $pairs[] = "{$label}={$value}";
            }
            $lines[] = "  {$b['measure']} by {$b['dimension']} [{$b['op']}]: ".implode(', ', $pairs);
        }

        return implode("\n", $lines);
    }

    private function meta(
        int $total,
        int $matched,
        int $sampled,
        array $columns,
        bool $truncated,
        bool $complete,
    ): array {
        $used = min($matched + $sampled, $total);

        return [
            'source' => $complete ? 'file' : 'sample',
            'total_rows' => $total,
            'rows_matched' => $matched,
            'rows_sampled' => $sampled,
            'columns_in_context' => $columns,
            'context_truncated' => $truncated,
            'coverage_pct' => $complete ? 100.0
                : ($total > 0 ? round($used / $total * 100, 1) : 0),
        ];
    }

    // ── Helpers ─────────────────────────────────────────────────────────────

    /** @param  list<array<int, mixed>>  $rows */
    private function renderRowBlock(string $heading, string $headerLine, array $rows): string
    {
        $block = "{$heading}\n{$headerLine}\n";
        foreach ($rows as $row) {
            $block .= implode(' | ', array_map('strval', $row))."\n";
        }

        return $block;
    }

    private function rowSearchText(array $columns, array $row): string
    {
        $parts = [];
        foreach ($columns as $i => $col) {
            $cell = isset($row[$i]) ? (string) $row[$i] : '';
            $parts[] = strtolower((string) $col.' '.$cell);
        }

        return implode(' ', $parts);
    }

    private function extractKeywords(string $question): array
    {
        $stop = [
            'what', 'is', 'the', 'are', 'a', 'an', 'of', 'in', 'for',
            'to', 'and', 'or', 'me', 'find', 'list', 'has', 'have',
            'how', 'many', 'which', 'that', 'with', 'by', 'from', 'do', 'it',
            'can', 'you', 'get', 'there', 'this', 'they', 'them', 'was', 'its',
        ];
        $words = preg_split('/\s+/', strtolower(trim($question)));
        $out = [];
        foreach ($words as $w) {
            $w = preg_replace('/[^a-z0-9_%]/i', '', $w);
            if (strlen($w) < 2 || in_array($w, $stop, true)) {
                continue;
            }
            if (str_contains($w, '_')) {
                $out[] = $w;
                foreach (explode('_', $w) as $p) {
                    if (strlen($p) > 2 && ! in_array($p, $stop, true)) {
                        $out[] = $p;
                    }
                }

                continue;
            }
            if (str_starts_with($w, 'corr')) {
                $out[] = 'correl';
            }
            $out[] = $w;
        }

        return array_values(array_unique(array_filter($out)));
    }
}
