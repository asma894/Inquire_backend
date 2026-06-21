<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Dataset;
use App\Services\PredictiveService;
use App\Services\UsageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DatasetApiController extends Controller
{
    public function __construct(
        private PredictiveService $predictor,
        private UsageService $usage,
    ) {}

    // ── Permission check ──────────────────────────────────────────────────────

    private function authorizeUpload(Request $request): void
    {
        $user = $request->user();

        // Admin-assigned Spatie permission / admin accounts: unlimited, no checks
        if ($user->hasPermissionTo('dataset.upload', 'web')
            || $user->isAdminUser()
            || $user->isSuperAdmin()) {
            return;
        }

        // Everyone else is governed by their plan's dataset limit. Users with no
        // active subscription fall back to the free Simple tier (3 datasets);
        // trialing/Pro/Business users get their plan's (unlimited) allowance.
        $this->enforceDatasetLimit($request);
    }

    /** Block dataset creation once the user is at their plan's dataset cap. */
    private function enforceDatasetLimit(Request $request): void
    {
        if (! $this->usage->canConsume($request->user(), 'datasets')) {
            abort($this->usage->deniedResponse($request->user(), 'datasets'));
        }
    }

    /** GET /api/datasets */
    public function index(Request $request)
    {
        $datasets = Dataset::where('user_id', $request->user()->id)
            ->latest()->get()
            ->map(fn ($d) => $d->toListArray());

        return response()->json(['data' => $datasets]);
    }

    /** POST /api/datasets/import-excel  (CSV / Excel) */
    public function importExcel(Request $request)
    {
        $this->authorizeUpload($request);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,xlsx,xls', 'max:51200'],
            'name' => ['nullable', 'string', 'max:100'],
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        $type = $ext === 'csv' ? 'csv' : 'excel';
        $name = $request->input('name') ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);

        $path = $file->store('datasets/'.$request->user()->id, 'local');

        [$columns, $rows, $count] = $this->parseFile(
            Storage::disk('local')->path($path), $ext
        );

        $dataset = Dataset::create([
            'user_id' => $request->user()->id,
            'name' => $name,
            'type' => $type,
            'records' => $count,
            'status' => 'active',
            'access' => 'full',
            'file_path' => $path,
            'preview_columns' => $columns,
            'preview_rows' => $rows,
        ]);

        $this->cacheAnalysis($dataset, Storage::disk('local')->path($path));

        return response()->json($dataset->toListArray(), 201);
    }

    /** POST /api/datasets/connect-sheets — Google Sheets URL or CSV/Excel file upload */
    public function connectSheets(Request $request)
    {
        $this->authorizeUpload($request);

        $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'sheet_url' => ['required_without:file', 'nullable', 'url'],
            'file' => ['required_without:sheet_url', 'nullable', 'file', 'mimes:csv,xlsx,xls', 'max:51200'],
        ]);

        if ($request->hasFile('file')) {
            return $this->connectSheetsFromFile($request);
        }

        return $this->connectSheetsFromUrl($request);
    }

    private function connectSheetsFromUrl(Request $request)
    {
        $csvUrl = $this->sheetsUrlToCsv($request->sheet_url);
        $csv = @file_get_contents($csvUrl);

        if (! $csv) {
            return response()->json([
                'message' => 'Could not fetch Google Sheet. Make sure it is publicly viewable.',
            ], 422);
        }

        // Persist the full sheet so the AI analyses every row, not just a preview.
        $userId = $request->user()->id;
        $filePath = null;
        try {
            $rel = 'datasets/'.$userId.'/'.uniqid('sheet_', true).'.csv';
            Storage::disk('local')->put($rel, $csv);
            $filePath = $rel;
            [$columns, $rows, $count] = $this->parseFile(Storage::disk('local')->path($rel), 'csv');
        } catch (\Throwable) {
            $tmp = tempnam(sys_get_temp_dir(), 'sheet_').'.csv';
            file_put_contents($tmp, $csv);
            [$columns, $rows, $count] = $this->parseFile($tmp, 'csv');
            @unlink($tmp);
        }

        $dataset = Dataset::create([
            'user_id' => $userId,
            'name' => $request->name,
            'type' => 'google_sheets',
            'records' => $count,
            'status' => 'active',
            'access' => 'full',
            'file_path' => $filePath,
            'sheet_url' => $request->sheet_url,
            'description' => json_encode(['source' => 'google_sheets_url']),
            'preview_columns' => $columns,
            'preview_rows' => $rows,
        ]);

        $this->cacheAnalysisFromPreview($dataset, $columns, $rows);

        return response()->json(array_merge($dataset->fresh()->toListArray(), [
            'import_mode' => 'url',
        ]), 201);
    }

    private function connectSheetsFromFile(Request $request)
    {
        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        $path = $file->store('datasets/'.$request->user()->id, 'local');

        [$columns, $rows, $count] = $this->parseFile(
            Storage::disk('local')->path($path), $ext
        );

        $dataset = Dataset::create([
            'user_id' => $request->user()->id,
            'name' => $request->name,
            'type' => 'google_sheets',
            'records' => $count,
            'status' => 'active',
            'access' => 'full',
            'file_path' => $path,
            'description' => json_encode([
                'source' => 'file_upload',
                'format' => $ext,
                'original_name' => $file->getClientOriginalName(),
            ]),
            'preview_columns' => $columns,
            'preview_rows' => $rows,
        ]);

        $this->cacheAnalysis($dataset, Storage::disk('local')->path($path));

        return response()->json(array_merge($dataset->toListArray(), [
            'import_mode' => 'file',
        ]), 201);
    }

    /** POST /api/datasets/connect-database */
    public function connectDatabase(Request $request)
    {
        $this->authorizeUpload($request);

        $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'driver' => ['required', 'in:mysql,pgsql,sqlsrv'],
            'host' => ['required', 'string'],
            'port' => ['required', 'integer'],
            'database' => ['required', 'string'],
            'username' => ['required', 'string'],
            'password' => ['nullable', 'string'],
            'query' => ['required', 'string', 'max:2000'],
        ]);

        // Trim inputs — mobile keyboards love to add a trailing space (or
        // autocapitalize), which otherwise yields a confusing "Unknown database".
        // NB: $request->query is Symfony's GET-params bag, not our input — read
        // the SQL via input('query').
        $host = trim((string) $request->host);
        $database = trim((string) $request->database);
        $username = trim((string) $request->username);
        $query = trim((string) $request->input('query'));

        try {
            $pdo = new \PDO(
                "{$request->driver}:host={$host};port={$request->port};dbname={$database}",
                $username,
                $request->password ?? '',
                [\PDO::ATTR_TIMEOUT => 5, \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]
            );

            $stmt = $pdo->query($query);
            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            if (empty($rows)) {
                return response()->json(['message' => 'Query returned no results.'], 422);
            }

            $columns = array_keys($rows[0]);
            $previewRows = array_map(fn ($r) => array_values($r), array_slice($rows, 0, 100));
            $filePath = $this->storeDatasetCsv($request->user()->id, $columns, $rows);

            $dataset = Dataset::create([
                'user_id' => $request->user()->id,
                'name' => $request->name,
                'type' => 'mysql',
                'file_path' => $filePath,
                'description' => json_encode([
                    'driver' => $request->driver,
                    'host' => $host,
                    'port' => $request->port,
                    'database' => $database,
                    'username' => $username,
                    'query' => $query,
                ]),
                'records' => count($rows),
                'status' => 'active',
                'access' => 'full',
                'preview_columns' => $columns,
                'preview_rows' => $previewRows,
            ]);

            $this->cacheAnalysisFromPreview($dataset, $columns, $previewRows);

            return response()->json($dataset->toListArray(), 201);

        } catch (\PDOException $e) {
            return response()->json([
                'message' => 'Database connection failed: '.$e->getMessage(),
            ], 422);
        }
    }

    /** POST /api/datasets/connect-api */
    public function connectApi(Request $request)
    {
        $this->authorizeUpload($request);

        $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'url' => ['required', 'url'],
            'method' => ['nullable', 'in:GET,POST'],
            'headers' => ['nullable', 'string'],
            'headers_json' => ['nullable', 'string'],
            'body' => ['nullable', 'string'],
            'json_path' => ['nullable', 'string'],
        ]);

        $method = $request->input('method', 'GET');
        $headers = [];
        $headersRaw = $request->input('headers_json') ?? $request->input('headers');
        if (is_string($headersRaw) && $headersRaw !== '') {
            try {
                $decoded = json_decode($headersRaw, true);
                $headers = is_array($decoded) ? $decoded : [];
            } catch (\Throwable) {
                $headers = [];
            }
        }

        try {
            $client = \Illuminate\Support\Facades\Http::withHeaders($headers)->timeout(15);
            $response = $method === 'POST'
                ? $client->post($request->url, json_decode($request->body ?? '{}', true))
                : $client->get($request->url);

            if ($response->failed()) {
                return response()->json(['message' => "API returned HTTP {$response->status()}."], 422);
            }

            $json = $response->json();

            if ($request->json_path) {
                foreach (explode('.', $request->json_path) as $key) {
                    $json = $json[$key] ?? null;
                    if ($json === null) {
                        break;
                    }
                }
            }

            if (is_array($json) && ! empty($json) && ! isset($json[0])) {
                $json = [$json];
            }

            if (! is_array($json) || empty($json)) {
                return response()->json([
                    'message' => 'API response is empty or not a JSON array. Try specifying a JSON path.',
                ], 422);
            }

            $columns = is_array($json[0]) ? array_keys($json[0]) : ['value'];
            $toRow = fn ($r) => is_array($r) ? array_values($r) : [$r];
            $previewRows = array_map($toRow, array_slice($json, 0, 100));
            $filePath = $this->storeDatasetCsv(
                $request->user()->id, $columns, array_map($toRow, $json)
            );

            $dataset = Dataset::create([
                'user_id' => $request->user()->id,
                'name' => $request->name,
                'type' => 'api',
                'file_path' => $filePath,
                'description' => json_encode(['source' => 'api', 'url' => $request->url]),
                'records' => count($json),
                'status' => 'active',
                'access' => 'full',
                'sheet_url' => $request->url,
                'preview_columns' => $columns,
                'preview_rows' => $previewRows,
            ]);

            $this->cacheAnalysisFromPreview($dataset, $columns, $previewRows);

            return response()->json($dataset->toListArray(), 201);

        } catch (\Throwable $e) {
            return response()->json(['message' => 'Failed to fetch API: '.$e->getMessage()], 422);
        }
    }

    /** POST /api/datasets/connect-firebase */
    public function connectFirebase(Request $request)
    {
        $this->authorizeUpload($request);

        $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'database_url' => ['required', 'url'],
            'path' => ['required', 'string'],
            'service_account' => ['nullable', 'string'],
        ]);

        $path = ltrim($request->path, '/');
        $baseUrl = rtrim($request->database_url, '/');
        $firebaseUrl = "{$baseUrl}/{$path}.json";
        $accessToken = null;

        if ($request->service_account) {
            try {
                $sa = json_decode($request->service_account, true, 512, JSON_THROW_ON_ERROR);
                $accessToken = $this->getFirebaseToken($sa);
            } catch (\Throwable $e) {
                return response()->json(['message' => 'Invalid service account JSON: '.$e->getMessage()], 422);
            }
        }

        try {
            $client = \Illuminate\Support\Facades\Http::timeout(15);
            if ($accessToken) {
                $client = $client->withToken($accessToken);
            }
            $response = $client->get($firebaseUrl);

            if ($response->status() === 401) {
                return response()->json([
                    'message' => 'Firebase authentication failed. Provide a valid service account or make the database public.',
                ], 422);
            }
            if ($response->failed()) {
                return response()->json([
                    'message' => "Firebase returned HTTP {$response->status()}. Check your URL and path.",
                ], 422);
            }

            $data = $response->json();

            if ($data === null) {
                return response()->json([
                    'message' => "Path '/{$path}' is empty or does not exist in your Firebase database.",
                ], 422);
            }

            [$columns, $allRows, $count] = $this->normalizeFirebaseData($data);
            $previewRows = array_slice($allRows, 0, 100);
            $filePath = $this->storeDatasetCsv($request->user()->id, $columns, $allRows);

            $dataset = Dataset::create([
                'user_id' => $request->user()->id,
                'name' => $request->name,
                'type' => 'firebase',
                'description' => json_encode([
                    'source' => 'firebase',
                    'database_url' => $request->database_url,
                    'path' => $request->path,
                ]),
                'records' => $count,
                'status' => 'active',
                'access' => 'full',
                'file_path' => $filePath,
                'sheet_url' => $firebaseUrl,
                'preview_columns' => $columns,
                'preview_rows' => $previewRows,
            ]);

            $this->cacheAnalysisFromPreview($dataset, $columns, $previewRows);

            return response()->json($dataset->toListArray(), 201);

        } catch (\Throwable $e) {
            return response()->json(['message' => 'Failed to connect to Firebase: '.$e->getMessage()], 422);
        }
    }

    /** GET /api/datasets/{id}/preview */
    public function preview(Request $request, int $id)
    {
        $dataset = Dataset::where('id', $id)
            ->where('user_id', $request->user()->id)->firstOrFail();

        return response()->json($dataset->toPreviewArray());
    }

    /**
     * GET /api/datasets/{id}/rows?page=1&per_page=50
     *
     * Paginated row access. For file-based datasets reads the file directly
     * so any page is available. For non-file datasets (Sheets, API, Firebase)
     * falls back to the stored preview_rows (max 100).
     *
     * Response:
     * { "columns": [...], "rows": [[...]], "page": 1, "per_page": 50,
     *   "total": 4823, "has_more": true }
     */
    public function rows(Request $request, int $id)
    {
        $dataset = Dataset::where('id', $id)
            ->where('user_id', $request->user()->id)->firstOrFail();

        $page = max(1, (int) $request->query('page', 1));
        $perPage = (int) $request->query('per_page', 50);
        $perPage = min(max($perPage, 10), 200); // clamp 10–200
        $offset = ($page - 1) * $perPage;

        // ── File-based dataset ────────────────────────────────────────────────
        if ($dataset->file_path) {
            $fullPath = Storage::disk('local')->path($dataset->file_path);
            if (file_exists($fullPath)) {
                $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
                [$headers, $rows, $total] = in_array($ext, ['xlsx', 'xls'])
                    ? $this->parseExcelPaged($fullPath, $offset, $perPage)
                    : $this->parseCsvPaged($fullPath, $offset, $perPage);

                return response()->json([
                    'columns' => $headers,
                    'rows' => $rows,
                    'page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                    'has_more' => ($offset + count($rows)) < $total,
                ]);
            }
        }

        // ── Fallback: stored preview_rows (max 100) ───────────────────────────
        $cols = $dataset->preview_columns ?? [];
        $allRows = $dataset->preview_rows ?? [];
        $total = $dataset->records ?? count($allRows);
        $slice = array_slice($allRows, $offset, $perPage);

        return response()->json([
            'columns' => $cols,
            'rows' => $slice,
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'has_more' => ($offset + count($slice)) < count($allRows),
        ]);
    }

    /** DELETE /api/datasets/{id} */
    public function destroy(Request $request, int $id)
    {
        $dataset = Dataset::where('id', $id)
            ->where('user_id', $request->user()->id)->firstOrFail();
        if ($dataset->file_path) {
            Storage::disk('local')->delete($dataset->file_path);
        }
        $dataset->delete();

        return response()->json(['message' => 'Dataset deleted.']);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function parseFile(string $path, string $ext): array
    {
        return in_array($ext, ['xlsx', 'xls']) ? $this->parseExcel($path) : $this->parseCsv($path);
    }

    private function parseCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        $headers = null;
        $rows = [];
        $count = 0;
        while (($line = fgetcsv($handle)) !== false) {
            if ($headers === null) {
                $headers = $line;

                continue;
            }
            if (count($line) === count($headers)) {
                if (count($rows) < 100) {
                    $rows[] = $line;
                }
                $count++;
            }
        }
        fclose($handle);

        return [$headers ?? [], $rows, $count];
    }

    private function parseExcel(string $path): array
    {
        if (! class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
            return [[], [], 0];
        }
        $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path)->getActiveSheet();
        $data = $sheet->toArray(null, true, true, false);
        $headers = array_shift($data) ?? [];

        return [$headers, array_slice($data, 0, 100), count($data)];
    }

    private function parseCsvPaged(string $path, int $offset, int $limit): array
    {
        $handle = fopen($path, 'r');
        $headers = fgetcsv($handle) ?: [];
        $total = 0;
        $rows = [];
        $index = 0;
        while (($line = fgetcsv($handle)) !== false) {
            if (count($line) === count($headers)) {
                if ($index >= $offset && count($rows) < $limit) {
                    $rows[] = $line;
                }
                $index++;
                $total++;
            }
        }
        fclose($handle);

        return [$headers, $rows, $total];
    }

    private function parseExcelPaged(string $path, int $offset, int $limit): array
    {
        if (! class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
            return [[], [], 0];
        }
        $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path)->getActiveSheet();
        $data = $sheet->toArray(null, true, true, false);
        $headers = array_shift($data) ?? [];
        $total = count($data);
        $rows = array_slice($data, $offset, $limit);

        return [$headers, $rows, $total];
    }

    private function sheetsUrlToCsv(string $url): string
    {
        if (preg_match('/\/d\/([a-zA-Z0-9_-]+)/', $url, $m)) {
            return "https://docs.google.com/spreadsheets/d/{$m[1]}/export?format=csv";
        }

        return $url;
    }

    /** @return array{0: list<string>, 1: list<array>, 2: int} columns, all rows, count */
    private function normalizeFirebaseData(mixed $data): array
    {
        if (is_array($data) && isset($data[0]) && is_array($data[0])) {
            return [
                array_keys($data[0]),
                array_map(fn ($r) => array_values($r), $data),
                count($data),
            ];
        }
        if (is_array($data) && ! empty($data)) {
            $first = reset($data);
            if (is_array($first)) {
                $columns = ['_key', ...array_keys($first)];
                $rows = [];
                foreach ($data as $key => $row) {
                    $rows[] = [$key, ...array_values($row)];
                }

                return [$columns, $rows, count($rows)];
            }
            $rows = [];
            foreach ($data as $k => $v) {
                $rows[] = [(string) $k, is_scalar($v) ? $v : json_encode($v)];
            }

            return [['key', 'value'], $rows, count($rows)];
        }

        return [['value'], [[is_scalar($data) ? $data : json_encode($data)]], 1];
    }

    private function cacheAnalysis(Dataset $dataset, string $filePath): void
    {
        try {
            $result = $this->predictor->analyse($filePath);
            if (! isset($result['error'])) {
                $dataset->update(['cached_analysis' => $result]);
            }
        } catch (\Throwable) {
            // Non-fatal — preview still works, analysis just won't be cached
        }
    }

    /**
     * Persist a remote dataset's full rows to a CSV on local disk and return the
     * relative path (for `file_path`), or null on failure. Rows are streamed to
     * disk so we don't build a second giant copy in memory. A null result is
     * non-fatal: the dataset still works from its stored preview rows.
     */
    private function storeDatasetCsv(int $userId, array $columns, iterable $rows): ?string
    {
        try {
            $relative = 'datasets/'.$userId.'/'.uniqid('remote_', true).'.csv';
            $fullPath = Storage::disk('local')->path($relative);
            $dir = dirname($fullPath);
            if (! is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $handle = fopen($fullPath, 'w');
            if ($handle === false) {
                return null;
            }
            fputcsv($handle, $columns);
            foreach ($rows as $row) {
                fputcsv($handle, array_values((array) $row));
            }
            fclose($handle);

            return $relative;
        } catch (\Throwable) {
            return null;
        }
    }

    private function cacheAnalysisFromPreview(Dataset $dataset, array $columns, array $rows): void
    {
        try {
            $tmp = tempnam(sys_get_temp_dir(), 'ds_').'.csv';
            $fh = fopen($tmp, 'w');
            fputcsv($fh, $columns);
            foreach ($rows as $row) {
                fputcsv($fh, $row);
            }
            fclose($fh);
            $result = $this->predictor->analyse($tmp);
            @unlink($tmp);
            if (! isset($result['error'])) {
                $dataset->update(['cached_analysis' => $result]);
            }
        } catch (\Throwable) {
            // Non-fatal
        }
    }

    private function getFirebaseToken(array $sa): string
    {
        $now = time();
        $header = base64url_encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $payload = base64url_encode(json_encode([
            'iss' => $sa['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.database https://www.googleapis.com/auth/userinfo.email',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now, 'exp' => $now + 3600,
        ]));
        $signing_input = "{$header}.{$payload}";
        $pkey = openssl_pkey_get_private($sa['private_key']);
        openssl_sign($signing_input, $signature, $pkey, 'sha256WithRSAEncryption');
        $jwt = "{$signing_input}.".base64url_encode($signature);
        $response = \Illuminate\Support\Facades\Http::asForm()->post(
            'https://oauth2.googleapis.com/token',
            ['grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $jwt]
        );
        if ($response->failed()) {
            throw new \Exception('Could not obtain Firebase token: '.$response->body());
        }

        return $response->json('access_token');
    }
}

if (! function_exists('base64url_encode')) {
    function base64url_encode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
