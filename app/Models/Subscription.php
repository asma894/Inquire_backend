<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscription extends Model
{
    protected $fillable = [
        'user_id',
        'plan_id',
        'type',
        'status',
        'starts_at',
        'trial_ends_at',
        'current_period_ends_at',
        'canceled_at',
        'notes',
        'updated_by',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'trial_ends_at' => 'datetime',
        'current_period_ends_at' => 'datetime',
        'canceled_at' => 'datetime',
    ];

    // ── Relationships ─────────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    // ── Scopes ────────────────────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['trialing', 'active']);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeExpired($query)
    {
        return $query->where('status', 'expired');
    }

    // ── Computed helpers ──────────────────────────────────────────────────────

    public function getIsActiveAttribute(): bool
    {
        return in_array($this->status, ['trialing', 'active']);
    }

    public function getIsTrialingAttribute(): bool
    {
        return $this->status === 'trialing';
    }

    public function getEndsAtAttribute(): ?\Carbon\Carbon
    {
        return $this->is_trialing ? $this->trial_ends_at : $this->current_period_ends_at;
    }

    public function getTrialDaysLeftAttribute(): int
    {
        if (! $this->trial_ends_at) {
            return 0;
        }

        return max(0, (int) now()->diffInDays($this->trial_ends_at, false));
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'trialing' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400',
            'active' => 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400',
            'pending' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400',
            'canceled' => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',
            'expired' => 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400',
            default => 'bg-gray-100 text-gray-500',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'trialing' => 'Trial',
            'active' => 'Active',
            'pending' => 'Pending',
            'canceled' => 'Canceled',
            'expired' => 'Expired',
            default => ucfirst($this->status),
        };
    }
}
