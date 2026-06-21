<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlansApiController extends Controller
{
    /**
     * GET /api/plans
     * Returns all active plans with trial eligibility info.
     * Used by the payment screen to populate the plan picker.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        // Has the user already consumed their free trial?
        $trialUsed = $user->subscriptions()->where('type', 'trial')->exists();

        $plans = Plan::active()
            ->ordered()
            ->get()
            ->map(function (Plan $plan) use ($trialUsed) {
                $trialDays = (int) ($plan->features['trial_days'] ?? 14);

                return [
                    'id' => $plan->id,
                    'name' => $plan->name,
                    'slug' => $plan->slug,
                    'interval' => $plan->interval,
                    'price' => (float) $plan->price,
                    'is_trial_eligible' => $plan->is_trial_eligible && ! $trialUsed,
                    'trial_days' => $plan->is_trial_eligible ? $trialDays : 0,
                    'features' => $plan->features ?? [],
                ];
            });

        return response()->json(['data' => $plans]);
    }
}
