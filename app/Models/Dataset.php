<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Dataset extends Model
{
    protected $fillable = [
        'user_id', 'name', 'type', 'description',
        'records', 'status', 'access',
        'file_path', 'sheet_url',
        'preview_columns', 'preview_rows',
        'cached_analysis', 'ai_insights',
    ];

    protected $casts = [
        'preview_columns' => 'array',
        'preview_rows' => 'array',
        'cached_analysis' => 'array',
        'ai_insights' => 'array',
        'records' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Updated: Format for list endpoints */
    public function toListArray(): array
    {
        $desc = $this->description ? json_decode($this->description, true) : [];

        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'source' => $desc['source'] ?? $this->type,
            'description' => $this->description,
            'records' => $this->records,
            'status' => $this->status,
            'access' => $this->access,
            'file_path' => $this->file_path,
            'sheet_url' => $this->sheet_url,
            'preview_columns' => $this->preview_columns,
            'preview_rows' => $this->preview_rows,
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }

    /** Updated: Format for preview endpoint */
    public function toPreviewArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'records' => $this->records,
            'status' => $this->status,
            'preview_columns' => $this->preview_columns,
            'preview_rows' => $this->preview_rows,
            'cached_analysis' => $this->cached_analysis,
            'ai_insights' => $this->ai_insights,
        ];
    }
}
