<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SecuritySetting extends Model
{
    protected $fillable = [
        'lockout_enabled',
        'max_attempts',
        'window_minutes',
        'lockout_type',
        'lockout_duration_minutes',
        'warn_after_attempts',
    ];

    protected $casts = [
        'lockout_enabled' => 'boolean',
        'max_attempts' => 'integer',
        'window_minutes' => 'integer',
        'lockout_duration_minutes' => 'integer',
        'warn_after_attempts' => 'integer',
    ];

    /**
     * The single configuration row. Created with defaults if it doesn't exist yet.
     */
    public static function current(): self
    {
        return static::first() ?? static::create([
            'lockout_enabled' => true,
            'max_attempts' => 5,
            'window_minutes' => 10,
            'lockout_type' => 'permanent',
            'lockout_duration_minutes' => 30,
            'warn_after_attempts' => 3,
        ]);
    }

    public function isTemporary(): bool
    {
        return $this->lockout_type === 'temporary';
    }
}
