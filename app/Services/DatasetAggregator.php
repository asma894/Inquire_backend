<?php

namespace App\Services;

use App\Support\DatasetSource;

/**
 * Computes real statistics and group-by aggregations over a [DatasetSource].
 *
 * Everything here is exact for the rows the source exposes (the whole file for
 * uploads). This is what makes the AI's answers and the charts trustworthy
 * instead of eyeballed from a 40-row sample.
 */
class DatasetAggregator
{
    /** Keep median memory bounded on huge files (a 100k sample median is exact enough). */
    private int $medianSampleCap = 100000;

    /** Stop tracking new distinct categories past this to bound memory. */
    private int $distinctCap = 5000;

    /** A column with at most this many distinct values is treated as a groupable dimension. */
    private int $maxDimCardinality = 15;

    /**
     * @return array{
     *   total:int, complete:bool,
     *   numeric: array<string, array{count:int,min:float,max:float,avg:float,median:float,sum:float}>,
     *   categorical: array<string, array{distinct:int|string, top: array<string,int>}>
     * }
     */
    public function profile(DatasetSource $source): array
    {
        $cols = $source->columns;
        $nCols = count($cols);
        $total = 0;

        $num = [];  // i => [count,sum,min,max,vals[]]
        $cat = [];  // i => [counts{}, overflow, nonEmpty]

        foreach ($source->rows() as $row) {
            $total++;
            for ($i = 0; $i < $nCols; $i++) {
                $val = $row[$i] ?? null;
                if ($val === null || $val === '') {
                    continue;
                }

                $cat[$i]['nonEmpty'] = ($cat[$i]['nonEmpty'] ?? 0) + 1;

                if (is_numeric($val)) {
                    $v = (float) $val;
                    if (! isset($num[$i])) {
                        $num[$i] = ['count' => 0, 'sum' => 0.0, 'min' => $v, 'max' => $v, 'vals' => []];
                    }
                    $num[$i]['count']++;
                    $num[$i]['sum'] += $v;
                    $num[$i]['min'] = min($num[$i]['min'], $v);
                    $num[$i]['max'] = max($num[$i]['max'], $v);
                    if (count($num[$i]['vals']) < $this->medianSampleCap) {
                        $num[$i]['vals'][] = $v;
                    }
                }

                // Track category counts for every column (cheap) so we can both
                // detect text columns and report their top values.
                if (! ($cat[$i]['overflow'] ?? false)) {
                    $key = (string) $val;
                    if (isset($cat[$i]['counts'][$key])) {
                        $cat[$i]['counts'][$key]++;
                    } elseif (count($cat[$i]['counts'] ?? []) < $this->distinctCap) {
                        $cat[$i]['counts'][$key] = 1;
                    } else {
                        $cat[$i]['overflow'] = true;
                    }
                }
            }
        }

        $numeric = [];
        $categorical = [];

        foreach ($cols as $i => $col) {
            $name = (string) $col;
            $nonEmpty = $cat[$i]['nonEmpty'] ?? 0;
            $numCount = $num[$i]['count'] ?? 0;

            // Treat as numeric only when most non-empty values are numbers — this
            // keeps id-like or mixed columns out of the numeric stats.
            if ($numCount > 0 && $numCount >= $nonEmpty * 0.8) {
                $numeric[$name] = [
                    'count' => $numCount,
                    'min' => round($num[$i]['min'], 2),
                    'max' => round($num[$i]['max'], 2),
                    'avg' => round($num[$i]['sum'] / $numCount, 2),
                    'median' => round($this->median($num[$i]['vals']), 2),
                    'sum' => round($num[$i]['sum'], 2),
                    // Distinct count lets callers tell low-card numerics (year,
                    // quarter — dimensions) apart from continuous measures (revenue).
                    'distinct' => ($cat[$i]['overflow'] ?? false)
                        ? PHP_INT_MAX
                        : count($cat[$i]['counts'] ?? []),
                    // Percentages/rates/scores are intensive — summing them is
                    // meaningless. Callers use this to drop the sum and keep avg.
                    'additive' => ! $this->isRateLike($name),
                ];
            } elseif ($nonEmpty > 0) {
                $counts = $cat[$i]['counts'] ?? [];
                arsort($counts);
                $categorical[$name] = [
                    'distinct' => ($cat[$i]['overflow'] ?? false) ? $this->distinctCap.'+' : count($counts),
                    'top' => array_slice($counts, 0, 5, true),
                ];
            }
        }

        return [
            'total' => $total,
            'complete' => $source->complete,
            'numeric' => $numeric,
            'categorical' => $categorical,
        ];
    }

    /**
     * Group rows by [$dimension] and aggregate [$measure] with [$op]
     * (sum|avg|count|min|max) over the whole source. Returns chart-ready
     * labels + values, ordered for readability.
     *
     * @return array{labels: list<string>, values: list<float>}|null
     */
    public function groupBy(
        DatasetSource $source,
        string $dimension,
        ?string $measure,
        string $op,
        int $limit = 12,
    ): ?array {
        $op = strtolower($op);
        if (! in_array($op, ['sum', 'avg', 'count', 'min', 'max'], true)) {
            $op = 'sum';
        }

        $di = $source->indexOf($dimension);
        if ($di === null) {
            return null;
        }
        $mi = $measure !== null ? $source->indexOf($measure) : null;
        if ($op !== 'count' && $mi === null) {
            return null; // need a real measure column for anything but a count
        }

        $groups = []; // label => [sum,count,min,max]
        foreach ($source->rows() as $row) {
            $label = trim((string) ($row[$di] ?? ''));
            if ($label === '') {
                $label = '(blank)';
            }
            if (! isset($groups[$label])) {
                $groups[$label] = ['sum' => 0.0, 'count' => 0, 'min' => null, 'max' => null];
            }
            $groups[$label]['count']++;
            if ($mi !== null) {
                $raw = $row[$mi] ?? null;
                if (is_numeric($raw)) {
                    $v = (float) $raw;
                    $groups[$label]['sum'] += $v;
                    $groups[$label]['min'] = $groups[$label]['min'] === null ? $v : min($groups[$label]['min'], $v);
                    $groups[$label]['max'] = $groups[$label]['max'] === null ? $v : max($groups[$label]['max'], $v);
                }
            }
        }

        if (empty($groups)) {
            return null;
        }

        $series = [];
        foreach ($groups as $label => $g) {
            $series[$label] = round((float) match ($op) {
                'count' => $g['count'],
                'avg' => $g['count'] > 0 ? $g['sum'] / $g['count'] : 0,
                'min' => $g['min'] ?? 0,
                'max' => $g['max'] ?? 0,
                default => $g['sum'],
            }, 2);
        }

        $series = $this->orderSeries($series, $op, $limit);

        return [
            'labels' => array_keys($series),
            'values' => array_values($series),
        ];
    }

    /**
     * Pre-compute exact group-by breakdowns of each continuous measure by each
     * low-cardinality dimension, in a single pass. This is what lets the AI
     * answer "<measure> by <dimension>" questions (revenue by region, ARR by
     * year…) accurately instead of claiming the data doesn't allow it.
     *
     * @param  array  $profile  output of profile()
     * @return list<array{measure:string, dimension:string, op:string, series: array<string,float>}>
     */
    public function breakdowns(
        DatasetSource $source,
        array $profile,
        int $maxDims = 8,
        int $maxMeasures = 4,
        int $limit = 12,
    ): array {
        // Classify columns: dimensions (few distinct values) vs continuous measures.
        $total = max(1, (int) ($profile['total'] ?? 0));
        $dims = [];       // name => distinct count (for "fewest first" ordering)
        $measures = [];   // ordered list of measure names
        foreach ($profile['numeric'] as $name => $s) {
            $d = $s['distinct'] ?? PHP_INT_MAX;
            if ($d >= 2 && $d <= $this->maxDimCardinality) {
                $dims[$name] = $d;
            } elseif ($d > $this->maxDimCardinality && $d < $total * 0.95) {
                // Continuous → something to sum/avg. Skip near-unique columns
                // (distinct ≈ row count): those are identifiers, not measures.
                $measures[] = $name;
            }
        }
        foreach ($profile['categorical'] as $name => $c) {
            $d = is_int($c['distinct']) ? $c['distinct'] : PHP_INT_MAX;
            if ($d >= 2 && $d <= $this->maxDimCardinality) {
                $dims[$name] = $d;
            }
        }
        if (empty($dims) || empty($measures)) {
            return [];
        }

        asort($dims); // fewest distinct first — the most "dimension-like"
        $dimNames = array_slice(array_keys($dims), 0, $maxDims);
        $measures = array_slice($measures, 0, $maxMeasures);

        $dimIdx = [];
        foreach ($dimNames as $n) {
            $dimIdx[$n] = $source->indexOf($n);
        }
        $measIdx = [];
        foreach ($measures as $n) {
            $measIdx[$n] = $source->indexOf($n);
        }

        // One pass: acc[dim][label] = ['count'=>int, 'meas'=>[name=>[sum,count]]]
        $acc = array_fill_keys($dimNames, []);
        foreach ($source->rows() as $row) {
            foreach ($dimNames as $dn) {
                $di = $dimIdx[$dn];
                if ($di === null) {
                    continue;
                }
                $label = trim((string) ($row[$di] ?? ''));
                if ($label === '') {
                    $label = '(blank)';
                }
                if (! isset($acc[$dn][$label])) {
                    $acc[$dn][$label] = ['count' => 0, 'meas' => []];
                }
                $acc[$dn][$label]['count']++;
                foreach ($measures as $mn) {
                    $mi = $measIdx[$mn];
                    if ($mi === null) {
                        continue;
                    }
                    $raw = $row[$mi] ?? null;
                    if (is_numeric($raw)) {
                        $m = &$acc[$dn][$label]['meas'][$mn];
                        $m['sum'] = ($m['sum'] ?? 0.0) + (float) $raw;
                        $m['count'] = ($m['count'] ?? 0) + 1;
                        unset($m);
                    }
                }
            }
        }

        $out = [];
        foreach ($measures as $mn) {
            foreach ($dimNames as $dn) {
                $sumSeries = [];
                $avgSeries = [];
                foreach ($acc[$dn] as $label => $g) {
                    $m = $g['meas'][$mn] ?? null;
                    if ($m === null || ($m['count'] ?? 0) === 0) {
                        continue;
                    }
                    $sumSeries[$label] = round($m['sum'], 2);
                    $avgSeries[$label] = round($m['sum'] / $m['count'], 2);
                }
                if (empty($sumSeries)) {
                    continue;
                }
                // Only sum additive quantities. For rates/percentages/scores the
                // sum is nonsense (e.g. adding up discount %), so emit avg only.
                $additive = $profile['numeric'][$mn]['additive'] ?? true;
                if ($additive) {
                    $out[] = ['measure' => $mn, 'dimension' => $dn, 'op' => 'sum',
                        'series' => $this->orderSeries($sumSeries, 'sum', $limit)];
                }
                $out[] = ['measure' => $mn, 'dimension' => $dn, 'op' => 'avg',
                    'series' => $this->orderSeries($avgSeries, 'avg', $limit)];
            }
        }

        return $out;
    }

    // ── Helpers ─────────────────────────────────────────────────────────────

    /**
     * True when a column holds an intensive quantity (percentage / rate / ratio /
     * score) whose SUM is meaningless. Name-based and language-aware so it stays
     * valid across datasets rather than tuned to one file.
     */
    private function isRateLike(string $name): bool
    {
        $n = mb_strtolower($name);

        if (str_contains($n, '%')) {
            return true;
        }

        foreach ([
            'pct', 'percent', 'pourcent', 'taux',
            'rate', 'ratio',
            'score', 'nps', 'csat', 'rating', 'satisfaction',
            'avg', 'average', 'mean', 'median',
        ] as $needle) {
            if (str_contains($n, $needle)) {
                return true;
            }
        }

        return false;
    }

    private function median(array $vals): float
    {
        $n = count($vals);
        if ($n === 0) {
            return 0.0;
        }
        sort($vals);
        $mid = intdiv($n, 2);

        return $n % 2 ? $vals[$mid] : ($vals[$mid - 1] + $vals[$mid]) / 2;
    }

    /**
     * Chronological order for date-like labels (so trends read left→right);
     * otherwise largest-first, capped, with the remainder folded into "Other"
     * when that total is still meaningful (sum/count).
     */
    private function orderSeries(array $series, string $op, int $limit): array
    {
        if ($this->looksChronological(array_keys($series))) {
            uksort($series, fn ($a, $b) => strcmp($a, $b));

            return array_slice($series, 0, max($limit, 24), true);
        }

        arsort($series);
        if (count($series) <= $limit) {
            return $series;
        }

        $top = array_slice($series, 0, $limit, true);
        if (in_array($op, ['sum', 'count'], true)) {
            $top['Other'] = round(array_sum(array_slice($series, $limit, null, true)), 2);
        }

        return $top;
    }

    private function looksChronological(array $labels): bool
    {
        $hits = 0;
        foreach ($labels as $l) {
            if (preg_match('/^\d{4}([-\/]\d{1,2}){0,2}$/', (string) $l)
                || preg_match('/^(jan|feb|mar|apr|may|jun|jul|aug|sep|oct|nov|dec)/i', (string) $l)) {
                $hits++;
            }
        }

        return $labels !== [] && $hits >= count($labels) * 0.8;
    }
}
