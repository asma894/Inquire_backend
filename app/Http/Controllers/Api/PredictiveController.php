<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Dataset;
use App\Services\PredictiveService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PredictiveController extends Controller
{
    public function __construct(private PredictiveService $predictor) {}

    /**
     * GET /api/datasets/{id}/analyse
     *
     * Query params:
     *   forecast_cols[]  — columns to forecast (default: first 3 numeric)
     *   forecast_steps   — how many periods ahead (default: 3)
     *
     * Response:
     * {
     *   "row_count": 5000,
     *   "column_count": 8,
     *   "columns": ["date","region","revenue","units","cost",...],
     *   "numeric_cols": ["revenue","units","cost"],
     *   "stats": {
     *     "revenue": {"count":5000,"min":10,"max":9800,"mean":450,"median":390,"std":210,...}
     *   },
     *   "trends": {
     *     "revenue": {"slope":2.3,"intercept":100,"r_squared":0.87,"direction":"increasing"}
     *   },
     *   "forecasts": {
     *     "revenue": [1250.5, 1252.8, 1255.1]
     *   },
     *   "anomalies": {
     *     "revenue": [{"row_index":42,"value":99999,"z_score":8.2,"row":{...}}]
     *   },
     *   "correlations": [
     *     {"col_a":"revenue","col_b":"units","r":0.91,"strength":"very strong"}
     *   ],
     *   "moving_average": {"column":"revenue","window":50,"values":[...]}
     * }
     */
    public function analyse(Request $request, int $id)
    {
        $dataset = Dataset::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        // Return cached analysis instantly if available
        if ($dataset->cached_analysis) {
            return response()->json($dataset->cached_analysis);
        }

        if (! $dataset->file_path) {
            $result = $this->analysePreview($dataset);
            // Cache the decoded result so next call is instant
            $decoded = $result->getData(true);
            if (! isset($decoded['error'])) {
                $dataset->update(['cached_analysis' => $decoded]);
            }

            return $result;
        }

        $fullPath = Storage::disk('local')->path($dataset->file_path);
        if (! file_exists($fullPath)) {
            $result = $this->analysePreview($dataset);
            $decoded = $result->getData(true);
            if (! isset($decoded['error'])) {
                $dataset->update(['cached_analysis' => $decoded]);
            }

            return $result;
        }

        $options = [
            'forecast_cols' => $request->query('forecast_cols', []),
            'forecast_steps' => (int) $request->query('forecast_steps', 3),
        ];

        $result = $this->predictor->analyse($fullPath, $options);

        if (isset($result['error'])) {
            return response()->json($result, 422);
        }

        // Cache for next time
        $dataset->update(['cached_analysis' => $result]);

        return response()->json($result);
    }

    /**
     * Fallback: analyse stored preview rows (Google Sheets datasets)
     */
    private function analysePreview(Dataset $dataset)
    {
        $cols = $dataset->preview_columns ?? [];
        $rows = $dataset->preview_rows ?? [];

        if (empty($cols) || empty($rows)) {
            return response()->json([
                'error' => 'No data available. For Google Sheets, reconnect to refresh data.',
            ], 422);
        }

        // Reconstruct associative rows from preview
        $assocRows = array_map(fn ($r) => array_combine($cols, $r), $rows);

        // Write temp CSV and run full analysis
        $tmp = tempnam(sys_get_temp_dir(), 'ds_').'.csv';
        $fh = fopen($tmp, 'w');
        fputcsv($fh, $cols);
        foreach ($assocRows as $row) {
            fputcsv($fh, $row);
        }
        fclose($fh);

        $result = $this->predictor->analyse($tmp);
        @unlink($tmp);

        return response()->json($result);
    }
}
