<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SupportTicket extends Model
{
    protected $fillable = [
        'user_id', 'assigned_to', 'subject',
        'status', 'priority', 'closed_at',
    ];

    protected $casts = [
        'closed_at' => 'datetime',
    ];

    // ── Relationships ─────────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function assignedAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SupportMessage::class, 'ticket_id')->orderBy('created_at');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(SupportMessage::class, 'ticket_id')->latestOfMany();
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public function unreadForAdmin(): int
    {
        return $this->messages()
            ->where('is_read', false)
            ->whereHas('sender', fn ($q) => $q->whereNotIn('role', ['superadmin'])
                ->where('signup_method', '!=', 'admin'))
            ->count();
    }

    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            'open' => ['label' => 'Open',        'class' => 'bg-blue-100 text-blue-700 dark:bg-blue-500/10 dark:text-blue-400'],
            'in_progress' => ['label' => 'In Progress',  'class' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-500/10 dark:text-yellow-400'],
            'closed' => ['label' => 'Closed',       'class' => 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300'],
            default => ['label' => ucfirst($this->status), 'class' => 'bg-gray-100 text-gray-600'],
        };
    }

    public function getPriorityBadgeAttribute(): array
    {
        return match ($this->priority) {
            'high' => ['label' => 'High',   'class' => 'bg-red-100 text-red-700 dark:bg-red-500/10 dark:text-red-400'],
            'medium' => ['label' => 'Medium', 'class' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-500/10 dark:text-yellow-400'],
            'low' => ['label' => 'Low',    'class' => 'bg-green-100 text-green-700 dark:bg-green-500/10 dark:text-green-400'],
            default => ['label' => ucfirst($this->priority), 'class' => 'bg-gray-100 text-gray-600'],
        };
    }
}
