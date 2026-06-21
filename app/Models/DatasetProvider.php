<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DatasetProvider extends Model
{
    use HasFactory;

    /** Types where the mobile user uploads a file — no credentials form. */
    public const FILE_UPLOAD_TYPES = ['pdf', 'excel', 'csv'];

    protected $fillable = [
        'name',
        'type',
        'slug',
        'is_enabled',
        'config',
        'created_by',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'config' => 'array',
    ];

    // ── Relationships ─────────────────────────────────────────────────────────

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ── Scopes ────────────────────────────────────────────────────────────────

    public function scopeEnabled($query)
    {
        return $query->where('is_enabled', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('name');
    }

    public function scopeForAdmin($query, int $adminId)
    {
        return $query->where('created_by', $adminId);
    }

    // ── Boot ──────────────────────────────────────────────────────────────────

    public static function boot(): void
    {
        parent::boot();

        static::creating(function (self $model) {
            if (empty($model->slug)) {
                $model->slug = static::uniqueSlug($model->name, $model->created_by);
            }
        });
    }

    public static function uniqueSlug(string $name, ?int $ownerId = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 1;

        while (
            static::where('slug', $slug)
                ->when($ownerId, fn ($q) => $q->where('created_by', $ownerId))
                ->exists()
        ) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }

    // ── Available types ───────────────────────────────────────────────────────

    public static function availableTypes(): array
    {
        return [
            'firebase' => 'Firebase / Firestore',
            'google_sheets' => 'Google Sheets',
            'mysql' => 'MySQL / Remote Database',
            'api' => 'External REST API',
            'json' => 'JSON URL',
            // 'pdf' intentionally omitted: there is no PDF connector in the API
            // and no flow mapping in the mobile app, so it was a dead option.
            'excel' => 'Excel / XLSX File Upload',
            'csv' => 'CSV File Upload',
        ];
    }

    // ── Mobile setup fields (filled by end user in the app, not by admin) ─────

    public static function mobileSetupFields(string $type): array
    {
        $commonName = [
            ['key' => 'name', 'label' => 'Dataset name', 'type' => 'text', 'required' => true, 'placeholder' => 'My dataset'],
        ];

        return match ($type) {
            'firebase' => array_merge($commonName, [
                ['key' => 'database_url', 'label' => 'Firebase Database URL', 'type' => 'url', 'required' => true, 'placeholder' => 'https://your-project.firebaseio.com'],
                ['key' => 'path', 'label' => 'Collection path', 'type' => 'text', 'required' => true, 'placeholder' => 'users'],
                ['key' => 'service_account', 'label' => 'Service Account JSON', 'type' => 'textarea', 'required' => false, 'placeholder' => '{"type":"service_account",...}'],
            ]),
            'google_sheets' => array_merge($commonName, [
                ['key' => 'sheet_url', 'label' => 'Google Sheets URL', 'type' => 'url', 'required' => false, 'placeholder' => 'https://docs.google.com/spreadsheets/d/...'],
                ['key' => 'file', 'label' => 'Spreadsheet file', 'type' => 'file', 'required' => false, 'accept' => '.csv,.xlsx,.xls'],
            ]),
            'mysql' => array_merge($commonName, [
                ['key' => 'driver', 'label' => 'Driver', 'type' => 'select', 'required' => true, 'options' => ['mysql', 'pgsql', 'sqlsrv'], 'default' => 'mysql'],
                ['key' => 'host', 'label' => 'Host', 'type' => 'text', 'required' => true, 'placeholder' => 'db.example.com'],
                ['key' => 'port', 'label' => 'Port', 'type' => 'number', 'required' => true, 'placeholder' => '3306'],
                ['key' => 'database', 'label' => 'Database', 'type' => 'text', 'required' => true, 'placeholder' => 'my_database'],
                ['key' => 'username', 'label' => 'Username', 'type' => 'text', 'required' => true, 'placeholder' => 'db_user'],
                ['key' => 'password', 'label' => 'Password', 'type' => 'password', 'required' => false, 'placeholder' => '••••••••'],
                ['key' => 'query', 'label' => 'SQL query', 'type' => 'textarea', 'required' => true, 'placeholder' => 'SELECT * FROM my_table LIMIT 1000'],
            ]),
            'api' => array_merge($commonName, [
                ['key' => 'url', 'label' => 'Endpoint URL', 'type' => 'url', 'required' => true, 'placeholder' => 'https://api.example.com/data'],
                ['key' => 'method', 'label' => 'Method', 'type' => 'select', 'required' => false, 'options' => ['GET', 'POST'], 'default' => 'GET'],
                ['key' => 'headers', 'label' => 'Headers (JSON)', 'type' => 'textarea', 'required' => false, 'placeholder' => '{"Authorization":"Bearer token"}'],
                ['key' => 'body', 'label' => 'Request body (POST)', 'type' => 'textarea', 'required' => false, 'placeholder' => '{}'],
                ['key' => 'json_path', 'label' => 'JSON path', 'type' => 'text', 'required' => false, 'placeholder' => 'data.records'],
            ]),
            'json' => array_merge($commonName, [
                ['key' => 'url', 'label' => 'JSON URL', 'type' => 'url', 'required' => true, 'placeholder' => 'https://example.com/data.json'],
            ]),
            'pdf', 'excel', 'csv' => array_merge($commonName, [
                ['key' => 'file', 'label' => 'File', 'type' => 'file', 'required' => true, 'accept' => match ($type) {
                    'csv' => '.csv',
                    'excel' => '.xlsx,.xls,.csv',
                    'pdf' => '.pdf',
                    default => '*',
                }],
            ]),
            default => $commonName,
        };
    }

    /** Dual input modes for types that support more than one way to connect (e.g. Google Sheets). */
    public static function mobileInputModes(string $type): ?array
    {
        if ($type !== 'google_sheets') {
            return null;
        }

        $nameField = [
            'key' => 'name',
            'label' => 'Dataset name',
            'type' => 'text',
            'required' => true,
            'placeholder' => 'My spreadsheet',
        ];

        return [
            [
                'key' => 'url',
                'label' => 'Google Sheets link',
                'description' => 'Paste a public Google Sheets URL. The sheet must be viewable by anyone with the link.',
                'connect_endpoint' => 'POST /api/datasets/connect-sheets',
                'content_type' => 'application/json',
                'form_fields' => [
                    $nameField,
                    [
                        'key' => 'sheet_url',
                        'label' => 'Google Sheets URL',
                        'type' => 'url',
                        'required' => true,
                        'placeholder' => 'https://docs.google.com/spreadsheets/d/...',
                    ],
                ],
            ],
            [
                'key' => 'file',
                'label' => 'Upload file',
                'description' => 'Drag and drop a CSV or Excel file exported from Google Sheets.',
                'connect_endpoint' => 'POST /api/datasets/connect-sheets',
                'content_type' => 'multipart/form-data',
                'form_fields' => [
                    $nameField,
                    [
                        'key' => 'file',
                        'label' => 'Spreadsheet file',
                        'type' => 'file',
                        'required' => true,
                        'accept' => '.csv,.xlsx,.xls',
                    ],
                ],
            ],
        ];
    }

    /** @deprecated Use mobileSetupFields() — admin dashboard no longer stores connection config. */
    public static function configFields(string $type): array
    {
        return [];
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public function isFileUploadType(): bool
    {
        return in_array($this->type, self::FILE_UPLOAD_TYPES, true);
    }

    /** @return 'file_upload'|'user_credentials'|'dual_input' */
    public function setupMode(): string
    {
        if ($this->type === 'google_sheets') {
            return 'dual_input';
        }

        return $this->isFileUploadType() ? 'file_upload' : 'user_credentials';
    }

    public function mobileConnectEndpoint(): ?string
    {
        return match ($this->type) {
            'firebase' => 'POST /api/datasets/connect-firebase',
            'google_sheets' => 'POST /api/datasets/connect-sheets',
            'mysql' => 'POST /api/datasets/connect-database',
            'api', 'json' => 'POST /api/datasets/connect-api',
            'excel', 'csv' => 'POST /api/datasets/import-excel',
            'pdf' => null,
            default => null,
        };
    }

    /** Admin dashboard never stores per-provider connection credentials. */
    public function needsConfig(): bool
    {
        return false;
    }

    public function isConfigured(): bool
    {
        return true;
    }

    public function getConfigValue(string $key, mixed $default = null): mixed
    {
        return $this->config[$key] ?? $default;
    }

    public function getTypeIconAttribute(): string
    {
        return match ($this->type) {
            'pdf' => '📄',
            'excel' => '📊',
            'csv' => '📋',
            'firebase' => '🔥',
            'google_sheets' => '🟢',
            'api' => '🔌',
            'json' => '📦',
            'mysql' => '🗄️',
            default => '📁',
        };
    }

    public function getTypeBadgeClassAttribute(): string
    {
        return match ($this->type) {
            'pdf' => 'bg-red-100 text-red-700 dark:bg-red-500/10 dark:text-red-400',
            'excel' => 'bg-green-100 text-green-700 dark:bg-green-500/10 dark:text-green-400',
            'csv' => 'bg-blue-100 text-blue-700 dark:bg-blue-500/10 dark:text-blue-400',
            'firebase' => 'bg-orange-100 text-orange-700 dark:bg-orange-500/10 dark:text-orange-400',
            'google_sheets' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400',
            'api' => 'bg-purple-100 text-purple-700 dark:bg-purple-500/10 dark:text-purple-400',
            'json' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-500/10 dark:text-yellow-400',
            'mysql' => 'bg-cyan-100 text-cyan-700 dark:bg-cyan-500/10 dark:text-cyan-400',
            default => 'bg-gray-100 text-gray-600',
        };
    }
}
