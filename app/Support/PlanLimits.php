<?php

namespace App\Support;

use App\Models\User;

/**
 * Single source of truth for per-plan usage limits.
 *
 * A null value means "unlimited". Metrics:
 *   - datasets : max datasets a user may OWN at once (hard cap, not monthly)
 *   - queries  : AI chat/voice messages allowed PER CALENDAR MONTH
 *   - exports  : PDF exports allowed PER CALENDAR MONTH
 *
 * Plans are keyed by their slug (see Plan::defaults()). A user with no active
 * subscription is treated as the free 'simple' tier.
 */
class PlanLimits
{
    public const LIMITS = [
        'simple' => ['datasets' => 3,   'queries' => 50,   'exports' => 10],
        'pro' => ['datasets' => null, 'queries' => null, 'exports' => null],
        'business' => ['datasets' => null, 'queries' => null, 'exports' => null],
    ];

    public const DEFAULT_SLUG = 'simple';

    /** All metric keys we track. */
    public const METRICS = ['datasets', 'queries', 'exports'];

    /**
     * Resolve the plan slug that governs this user's limits.
     * Admins / super-admins are effectively unlimited (treated as 'business').
     */
    public static function slugForUser(User $user): string
    {
        if ($user->isSuperAdmin() || $user->isAdminUser()) {
            return 'business';
        }

        $slug = $user->activeSubscription()->with('plan')->first()?->plan?->slug;

        return $slug && isset(self::LIMITS[$slug]) ? $slug : self::DEFAULT_SLUG;
    }

    /** Limit map (datasets/queries/exports) for the given user. null = unlimited. */
    public static function forUser(User $user): array
    {
        return self::LIMITS[self::slugForUser($user)] ?? self::LIMITS[self::DEFAULT_SLUG];
    }

    /** Limit for a single metric, or null if unlimited / unknown. */
    public static function limit(User $user, string $metric): ?int
    {
        return self::forUser($user)[$metric] ?? null;
    }
}
