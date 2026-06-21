<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'name', 'email', 'password',
        'avatar', 'phone', 'bio',
        'role', 'status',
        'signup_method', 'last_active_at',
        'admin_id',
        // OTP / 2FA
        'email_verified_at',
        'email_otp', 'email_otp_expires_at',
        'two_factor_enabled', 'two_factor_otp', 'two_factor_otp_expires_at',
        'notifications_enabled',
        'login_attempts', 'locked_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'email_otp_expires_at' => 'datetime',
            'two_factor_enabled' => 'boolean',
            'notifications_enabled' => 'boolean',
            'two_factor_otp_expires_at' => 'datetime',
            'last_active_at' => 'datetime',
            'password' => 'hashed',
            'locked_at' => 'datetime',
        ];
    }

    // ── Accessors ─────────────────────────────────────────────────────────────

    public function getFirstNameAttribute(): string
    {
        return explode(' ', $this->name)[0] ?? '';
    }

    public function getLastNameAttribute(): string
    {
        return explode(' ', $this->name, 2)[1] ?? '';
    }

    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar) {
            $diskPath = storage_path('app/public/'.$this->avatar);
            if (file_exists($diskPath)) {
                $mime = mime_content_type($diskPath);
                $data = base64_encode(file_get_contents($diskPath));

                return "data:{$mime};base64,{$data}";
            }
        }

        $name = $this->name ?: 'User';
        $words = preg_split('/\s+/', trim($name));
        $initials = strtoupper(
            count($words) >= 2
                ? $words[0][0].$words[1][0]
                : substr($words[0], 0, 2)
        );

        $bg = '#E0E7FF';
        $text = '#4338CA';

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="128" height="128" viewBox="0 0 128 128">'
             .'<rect width="128" height="128" rx="64" fill="'.$bg.'"/>'
             .'<text x="64" y="64" dominant-baseline="central" text-anchor="middle" '
             .'font-family="ui-sans-serif,system-ui,sans-serif" font-size="52" '
             .'font-weight="700" fill="'.$text.'">'.$initials.'</text>'
             .'</svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    // ── Online status ─────────────────────────────────────────────────────────

    /**
     * User is online if:
     * - Web user: has active session in last 5 minutes
     * - API user: has last_active_at in last 5 minutes
     */
    public function isOnline(): bool
    {
        // Check API activity first (mobile users)
        if ($this->last_active_at && $this->last_active_at->gt(now()->subMinutes(5))) {
            return true;
        }

        // Check web sessions (admin panel users)
        return DB::table('sessions')
            ->where('user_id', $this->id)
            ->where('last_activity', '>=', now()->subMinutes(5)->timestamp)
            ->exists();
    }

    public function getLastSeenAttribute(): string
    {
        // Get most recent activity from either source
        $webSession = DB::table('sessions')
            ->where('user_id', $this->id)
            ->orderByDesc('last_activity')
            ->value('last_activity');

        $webTime = $webSession ? \Carbon\Carbon::createFromTimestamp($webSession) : null;
        $apiTime = $this->last_active_at;

        // Use whichever is more recent
        $lastSeen = null;
        if ($webTime && $apiTime) {
            $lastSeen = $webTime->gt($apiTime) ? $webTime : $apiTime;
        } else {
            $lastSeen = $webTime ?? $apiTime;
        }

        if (! $lastSeen) {
            return 'Never';
        }
        if ($lastSeen->gt(now()->subMinutes(5))) {
            return 'Online';
        }
        if ($lastSeen->gt(now()->subHour())) {
            return $lastSeen->diffForHumans();
        }
        if ($lastSeen->isToday()) {
            return 'Today at '.$lastSeen->format('H:i');
        }

        return $lastSeen->format('M d, Y H:i');
    }

    // ── Signup method helper ──────────────────────────────────────────────────

    public function getSignupMethodBadgeAttribute(): array
    {
        return match ($this->signup_method) {
            'google' => ['label' => 'Google',  'color' => 'bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-400'],
            'twitter' => ['label' => 'Twitter', 'color' => 'bg-sky-50 text-sky-700 dark:bg-sky-500/10 dark:text-sky-400'],
            'admin' => ['label' => 'Admin',   'color' => 'bg-purple-50 text-purple-700 dark:bg-purple-500/10 dark:text-purple-400'],
            default => ['label' => 'Email',   'color' => 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300'],
        };
    }

    // ── Role / status helpers ─────────────────────────────────────────────────

    public function isSuperAdmin(): bool
    {
        return $this->role === 'superadmin';
    }

    public function isAdminUser(): bool
    {
        return $this->signup_method === 'admin';
    }

    public function isMobileUser(): bool
    {
        return in_array($this->signup_method, ['email', 'google', 'twitter']);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    // ── Relationships ─────────────────────────────────────────────────────────

    public function adminNotifications(): HasMany
    {
        return $this->hasMany(AdminNotification::class, 'triggered_by');
    }

    /** The admin (superadmin) who owns this mobile user's workspace. */
    public function adminUser(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    /** Mobile users assigned to this admin. */
    public function mobileUsers(): HasMany
    {
        return $this->hasMany(User::class, 'admin_id');
    }

    // ── Subscription relationships ────────────────────────────────────────────

    public function subscriptions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * The user's current subscription, if any.
     *
     * "Active" means status is trialing/active AND the relevant end date has
     * not passed. This lazy date-check means a lapsed trial stops granting
     * access automatically — no scheduler needed. Plan limits then fall back
     * to the free Simple tier.
     */
    public function activeSubscription(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Subscription::class)
            ->whereIn('status', ['trialing', 'active'])
            ->where(function ($q) {
                // Trialing: trial window must not have ended
                $q->where(function ($q) {
                    $q->where('status', 'trialing')
                        ->where(function ($q) {
                            $q->whereNull('trial_ends_at')
                                ->orWhere('trial_ends_at', '>', now());
                        });
                })
                // Active (paid): billing period must not have ended (null = no expiry)
                    ->orWhere(function ($q) {
                        $q->where('status', 'active')
                            ->where(function ($q) {
                                $q->whereNull('current_period_ends_at')
                                    ->orWhere('current_period_ends_at', '>', now());
                            });
                    });
            })
            ->latestOfMany();
    }

    public function payments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function conversations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\Conversation::class);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public function getActivePlanNameAttribute(): string
    {
        return $this->activeSubscription?->plan?->name ?? 'No Plan';
    }

    public function getSubscriptionStatusAttribute(): string
    {
        return $this->activeSubscription?->status_label ?? 'None';
    }

    // ── Login lock helpers ────────────────────────────────────────────────────

    public function isLocked(): bool
    {
        return $this->locked_at !== null;
    }

    public function lockAccount(): void
    {
        $this->update(['locked_at' => now()]);
    }

    public function resetLoginAttempts(): void
    {
        $this->update(['login_attempts' => 0, 'locked_at' => null]);
    }
}
