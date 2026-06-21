<?php

namespace App\Services;

use App\Models\Dataset;
use App\Models\UsageEvent;
use App\Models\User;
use App\Support\PlanLimits;

/**
 * Computes current usage, enforces plan limits, and records metered events.
 *
 * Metric semantics:
 *   - datasets : current COUNT of owned datasets (a standing cap)
 *   - queries  : metered events this calendar month
 *   - exports  : metered events this calendar month
 */
class UsageService
{
    /** Current usage for every metric. */
    public function used(User $user): array
    {
        return [
            'datasets' => Dataset::where('user_id', $user->id)->count(),
            'queries' => $this->monthlyCount($user, 'query'),
            'exports' => $this->monthlyCount($user, 'export'),
        ];
    }

    private function monthlyCount(User $user, string $type): int
    {
        return UsageEvent::where('user_id', $user->id)
            ->where('type', $type)
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();
    }

    /**
     * Whether the user may perform one more action of [$metric].
     * Unlimited (null limit) always returns true.
     */
    public function canConsume(User $user, string $metric): bool
    {
        $limit = PlanLimits::limit($user, $metric);
        if ($limit === null) {
            return true; // unlimited
        }

        return $this->used($user)[$metric] < $limit;
    }

    /** Record one metered event ('query' | 'export'). Datasets are counted directly. */
    public function record(User $user, string $type): void
    {
        UsageEvent::create(['user_id' => $user->id, 'type' => $type]);
    }

    /**
     * Consistent 403 payload when a plan limit is hit. The mobile app keys off
     * `error == 'plan_limit'` to show an upgrade prompt; `message` is the
     * human-readable fallback shown in snackbars.
     */
    public function deniedResponse(User $user, string $metric): \Illuminate\Http\JsonResponse
    {
        $limit = PlanLimits::limit($user, $metric);
        $noun = match ($metric) {
            'datasets' => 'datasets',
            'queries' => 'AI queries this month',
            'exports' => 'PDF exports this month',
            default => $metric,
        };
        $message = "You've reached your plan's limit of {$limit} {$noun}. Upgrade your plan to do more.";

        return response()->json([
            'message' => $message,
            'error' => 'plan_limit',
            'metric' => $metric,
            'limit' => $limit,
            'plan' => PlanLimits::slugForUser($user),
        ], 403);
    }

    /**
     * Full snapshot for the /usage endpoint and the profile stat strip.
     * limit === null is serialized as null (the client renders it as ∞).
     */
    public function snapshot(User $user): array
    {
        $slug = PlanLimits::slugForUser($user);
        $limits = PlanLimits::LIMITS[$slug] ?? PlanLimits::LIMITS[PlanLimits::DEFAULT_SLUG];
        $used = $this->used($user);

        $metrics = [];
        foreach (PlanLimits::METRICS as $m) {
            $limit = $limits[$m];
            $metrics[$m] = [
                'used' => $used[$m],
                'limit' => $limit,                                  // null = unlimited
                'remaining' => $limit === null ? null : max(0, $limit - $used[$m]),
            ];
        }

        return [
            'plan' => $slug,
            'period_resets_at' => now()->startOfMonth()->addMonth()->toIso8601String(),
            'metrics' => $metrics,
        ];
    }
}
