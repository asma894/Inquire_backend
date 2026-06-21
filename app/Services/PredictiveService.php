<?php

namespace App\Services;

/**
 * PredictiveService — server-side statistical analysis on full CSV/Excel files.
 *
 * Algorithms implemented (no external ML library needed):
 *   - Linear regression (trend + forecast)
 *   - Weighted moving average
 *   - Anomaly detection (Z-score method)
 *   - Column statistics (mean, median, std, min, max, quartiles)
 *   - Correlation between two numeric columns
 *   - Top N / group aggregation
 */
class PredictiveService
{
    private int $maxRows = 100_000; // memory guard

    // ── Public API ────────────────────────────────────────────────────────────

    /**
     * Full analysis pipeline.
     * Returns structured result consumed by PredictiveController → Flutter.
     */
    public function analyse(string $filePath, array $options = []): array
    {
        $rows = $this->loadFile($filePath);
        if (empty($rows)) {
            return ['error' => 'File is empty or could not be parsed.'];
        }

        $headers = array_keys($rows[0]);
        $numericCols = $this->numericColumns($rows, $headers);
        $result = [
            'row_count' => count($rows),
            'column_count' => count($headers),
            'columns' => $headers,
            'numeric_cols' => $numericCols,
            'stats' => [],
            'trends' => [],
            'forecasts' => [],
            'anomalies' => [],
            'correlations' => [],
        ];

        // Column stats for every numeric column
        foreach ($numericCols as $col) {
            $values = $this->extractNumeric($rows, $col);
            $result['stats'][$col] = $this->columnStats($values);
        }

        // Trend + forecast for columns requested (or first 3 numeric by default)
        $forecastCols = $options['forecast_cols']
            ?? array_slice($numericCols, 0, 3);
        $forecastSteps = (int) ($options['forecast_steps'] ?? 3);

        foreach ($forecastCols as $col) {
            $values = $this->extractNumeric($rows, $col);
            $lr = $this->linearRegression($values);
            $forecast = [];
            $n = count($values);
            for ($i = 1; $i <= $forecastSteps; $i++) {
                $forecast[] = round($lr['slope'] * ($n + $i) + $lr['intercept'], 4);
            }
            $result['trends'][$col] = $lr;
            $result['forecasts'][$col] = $forecast;
        }

        // Anomaly detection for numeric columns
        foreach ($numericCols as $col) {
            $values = $this->extractNumeric($rows, $col);
            $anomalies = $this->detectAnomalies($values, $rows, $col);
            if (! empty($anomalies)) {
                $result['anomalies'][$col] = $anomalies;
            }
        }

        // Pairwise correlations for first 5 numeric cols
        $corrCols = array_slice($numericCols, 0, 5);
        for ($i = 0; $i < count($corrCols); $i++) {
            for ($j = $i + 1; $j < count($corrCols); $j++) {
                $a = $this->extractNumeric($rows, $corrCols[$i]);
                $b = $this->extractNumeric($rows, $corrCols[$j]);
                $r = $this->pearsonCorrelation($a, $b);
                if ($r !== null) {
                    $result['correlations'][] = [
                        'col_a' => $corrCols[$i],
                        'col_b' => $corrCols[$j],
                        'r' => round($r, 4),
                        'strength' => $this->correlationLabel($r),
                    ];
                }
            }
        }

        // Moving average for first numeric column (useful for time-series)
        if (! empty($numericCols)) {
            $col = $numericCols[0];
            $values = $this->extractNumeric($rows, $col);
            $window = max(3, (int) (count($values) / 10));
            $result['moving_average'] = [
                'column' => $col,
                'window' => $window,
                'values' => $this->movingAverage($values, $window),
            ];
        }

        return $result;
    }

    // ── Algorithms ────────────────────────────────────────────────────────────

    private function columnStats(array $values): array
    {
        if (empty($values)) {
            return [];
        }
        sort($values);
        $n = count($values);
        $mean = array_sum($values) / $n;

        $variance = array_sum(array_map(fn ($v) => ($v - $mean) ** 2, $values)) / $n;
        $std = sqrt($variance);

        $median = $n % 2 === 0
            ? ($values[$n / 2 - 1] + $values[$n / 2]) / 2
            : $values[(int) ($n / 2)];

        $q1 = $values[(int) ($n * 0.25)];
        $q3 = $values[(int) ($n * 0.75)];

        return [
            'count' => $n,
            'min' => round(min($values), 4),
            'max' => round(max($values), 4),
            'mean' => round($mean, 4),
            'median' => round($median, 4),
            'std' => round($std, 4),
            'q1' => round($q1, 4),
            'q3' => round($q3, 4),
            'iqr' => round($q3 - $q1, 4),
        ];
    }

    /** Ordinary least squares linear regression */
    private function linearRegression(array $values): array
    {
        $n = count($values);
        if ($n < 2) {
            return ['slope' => 0, 'intercept' => 0, 'r_squared' => 0];
        }

        $xs = range(1, $n);
        $xMean = ($n + 1) / 2;
        $yMean = array_sum($values) / $n;

        $num = 0;
        $den = 0;
        for ($i = 0; $i < $n; $i++) {
            $num += ($xs[$i] - $xMean) * ($values[$i] - $yMean);
            $den += ($xs[$i] - $xMean) ** 2;
        }

        $slope = $den != 0 ? $num / $den : 0;
        $intercept = $yMean - $slope * $xMean;

        // R²
        $ssTot = array_sum(array_map(fn ($y) => ($y - $yMean) ** 2, $values));
        $ssRes = 0;
        for ($i = 0; $i < $n; $i++) {
            $ssRes += ($values[$i] - ($slope * $xs[$i] + $intercept)) ** 2;
        }
        $r2 = $ssTot > 0 ? 1 - $ssRes / $ssTot : 0;

        $direction = $slope > 0.001 ? 'increasing' : ($slope < -0.001 ? 'decreasing' : 'stable');

        return [
            'slope' => round($slope, 6),
            'intercept' => round($intercept, 4),
            'r_squared' => round($r2, 4),
            'direction' => $direction,
        ];
    }

    /** Weighted moving average */
    private function movingAverage(array $values, int $window): array
    {
        $result = [];
        $n = count($values);
        for ($i = $window - 1; $i < $n; $i++) {
            $slice = array_slice($values, $i - $window + 1, $window);
            $result[] = round(array_sum($slice) / $window, 4);
        }

        return $result;
    }

    /** Z-score anomaly detection. Threshold = 3σ */
    private function detectAnomalies(array $values, array $rows, string $col): array
    {
        $n = count($values);
        if ($n < 10) {
            return [];
        }

        $mean = array_sum($values) / $n;
        $std = sqrt(array_sum(array_map(fn ($v) => ($v - $mean) ** 2, $values)) / $n);
        if ($std == 0) {
            return [];
        }

        $anomalies = [];
        foreach ($values as $i => $v) {
            $z = abs(($v - $mean) / $std);
            if ($z > 3) {
                $anomalies[] = [
                    'row_index' => $i,
                    'value' => $v,
                    'z_score' => round($z, 2),
                    'row' => array_slice($rows[$i] ?? [], 0, 5), // first 5 cols as context
                ];
            }
        }

        return array_slice($anomalies, 0, 20); // cap at 20
    }

    /** Pearson correlation coefficient */
    private function pearsonCorrelation(array $a, array $b): ?float
    {
        $n = min(count($a), count($b));
        if ($n < 3) {
            return null;
        }
        $a = array_slice($a, 0, $n);
        $b = array_slice($b, 0, $n);

        $ma = array_sum($a) / $n;
        $mb = array_sum($b) / $n;

        $num = $da2 = $db2 = 0;
        for ($i = 0; $i < $n; $i++) {
            $da = $a[$i] - $ma;
            $db = $b[$i] - $mb;
            $num += $da * $db;
            $da2 += $da ** 2;
            $db2 += $db ** 2;
        }

        $den = sqrt($da2 * $db2);

        return $den > 0 ? $num / $den : null;
    }

    private function correlationLabel(float $r): string
    {
        $abs = abs($r);
        if ($abs >= 0.9) {
            return 'very strong';
        }
        if ($abs >= 0.7) {
            return 'strong';
        }
        if ($abs >= 0.5) {
            return 'moderate';
        }
        if ($abs >= 0.3) {
            return 'weak';
        }

        return 'negligible';
    }

    // ── File parsing ──────────────────────────────────────────────────────────

    private function loadFile(string $filePath): array
    {
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        return match ($ext) {
            'csv' => $this->parseCsv($filePath),
            'xlsx', 'xls' => $this->parseExcel($filePath),
            default => $this->parseCsv($filePath),
        };
    }

    private function parseCsv(string $path): array
    {
        if (! file_exists($path)) {
            return [];
        }
        $handle = fopen($path, 'r');
        $headers = null;
        $rows = [];
        $count = 0;

        while (($line = fgetcsv($handle)) !== false && $count < $this->maxRows) {
            if ($headers === null) {
                $headers = $line;

                continue;
            }
            if (count($line) === count($headers)) {
                $rows[] = array_combine($headers, $line);
                $count++;
            }
        }
        fclose($handle);

        return $rows;
    }

    private function parseExcel(string $path): array
    {
        if (! class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
            return [];
        }
        try {
            $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path)
                ->getActiveSheet();
            $data = $sheet->toArray(null, true, true, false);
            if (empty($data)) {
                return [];
            }
            $headers = array_shift($data);
            $rows = [];
            foreach (array_slice($data, 0, $this->maxRows) as $row) {
                if (array_filter($row)) {
                    $rows[] = array_combine($headers, array_pad($row, count($headers), null));
                }
            }

            return $rows;
        } catch (\Throwable) {
            return [];
        }
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function numericColumns(array $rows, array $headers): array
    {
        // Sample first 100 rows to detect numeric columns
        $sample = array_slice($rows, 0, 100);
        $numeric = [];
        foreach ($headers as $col) {
            $nonEmpty = array_filter($sample, fn ($r) => $r[$col] !== '' && $r[$col] !== null);
            if (empty($nonEmpty)) {
                continue;
            }
            $numericCount = count(array_filter($nonEmpty,
                fn ($r) => is_numeric(str_replace([',', ' '], '', $r[$col]))));
            if ($numericCount / count($nonEmpty) > 0.8) {
                $numeric[] = $col;
            }
        }

        return $numeric;
    }

    private function extractNumeric(array $rows, string $col): array
    {
        $result = [];
        foreach ($rows as $row) {
            $v = str_replace([',', ' ', '$', '€', '%'], '', $row[$col] ?? '');
            if (is_numeric($v)) {
                $result[] = (float) $v;
            }
        }

        return $result;
    }
}
