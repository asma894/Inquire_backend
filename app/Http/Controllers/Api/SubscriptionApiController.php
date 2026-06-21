<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\SubscriptionResource;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionApiController extends Controller
{
    /**
     * GET /api/subscriptions/current
     * Returns the user's active/trialing subscription (after auto-expiring stale ones), or null.
     */
    public function current(Request $request): JsonResponse
    {
        $sub = $request->user()
            ->activeSubscription()
            ->with('plan')
            ->first();

        // Auto-expire subscriptions whose period has already ended
        if ($sub) {
            $endsAt = $sub->status === 'trialing'
                ? $sub->trial_ends_at
                : $sub->current_period_ends_at;

            if ($endsAt && $endsAt->isPast()) {
                $sub->update(['status' => 'expired']);
                $sub = null;
            }
        }

        return response()->json([
            'subscription' => $sub ? (new SubscriptionResource($sub))->resolve() : null,
        ]);
    }

    /**
     * POST /api/subscriptions/trial
     * Body: { "plan_id": "simple" | "monthly" | "yearly" | etc. }
     * Starts a free trial using the trial duration configured on the plan (default 14 days).
     */
    public function startTrial(Request $request): JsonResponse
    {
        $request->validate([
            'plan_id' => ['required'],
        ]);

        $user = $request->user();

        // Auto-expire any stale active subscription before checking
        $existing = $user->activeSubscription()->with('plan')->first();
        if ($existing) {
            $endsAt = $existing->status === 'trialing'
                ? $existing->trial_ends_at
                : $existing->current_period_ends_at;

            if ($endsAt && $endsAt->isPast()) {
                $existing->update(['status' => 'expired']);
            } else {
                return response()->json(['message' => 'You already have an active subscription.'], 409);
            }
        }

        // Also block if user already used a trial before
        if ($user->subscriptions()->where('type', 'trial')->exists()) {
            return response()->json(['message' => 'You have already used your free trial.'], 409);
        }

        // A free trial always grants PRO-level access (unlimited) — the whole
        // point of a trial is to experience the premium tier. After it ends the
        // user falls back to the free Simple tier (see PlanLimits / activeSubscription).
        // We honour an explicit Business request, otherwise trial = Pro.
        $requested = strtolower((string) $request->plan_id);
        $trialSlug = $requested === 'business' ? 'business' : 'pro';

        $plan = Plan::where('slug', $trialSlug)->where('is_active', true)->first()
            ?? Plan::where('slug', 'pro')->where('is_active', true)->first()
            ?? Plan::where('slug', 'simple')->where('is_active', true)->first();

        if (! $plan) {
            return response()->json(['message' => 'No active plan found to start a trial.'], 422);
        }

        // Trial duration: from plan features['trial_days'] or default 14
        $trialDays = (int) ($plan->features['trial_days'] ?? 14);

        $subscription = Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'type' => 'trial',
            'status' => 'trialing',
            'starts_at' => now(),
            'trial_ends_at' => now()->addDays($trialDays),
        ]);

        $subscription->load('plan');

        return response()->json([
            'subscription' => (new SubscriptionResource($subscription))->resolve(),
        ], 201);
    }

    /**
     * POST /api/subscriptions/cancel
     */
    public function cancel(Request $request): JsonResponse
    {
        $sub = $request->user()->activeSubscription;

        if (! $sub) {
            return response()->json(['message' => 'No active subscription found.'], 404);
        }

        $sub->update([
            'status' => 'canceled',
            'canceled_at' => now(),
        ]);

        return response()->json(['message' => 'Subscription canceled successfully.']);
    }
}
