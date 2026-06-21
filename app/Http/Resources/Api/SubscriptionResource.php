<?php

namespace App\Http\Resources\Api;

use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubscriptionResource extends JsonResource
{
    /**
     * @param  Subscription  $resource
     */
    public function toArray(Request $request): array
    {
        $sub = $this->resource;
        $plan = $sub->plan;

        $isTrialing = $sub->status === 'trialing';
        $endsAt = $isTrialing ? $sub->trial_ends_at : $sub->current_period_ends_at;

        return [
            'id' => $sub->id,
            'plan_id' => $plan->slug,
            'plan_name' => $plan->name,
            'status' => $sub->status,
            // Mobile-friendly aliases (avoid showing "canceled" from payment status confusion)
            'status_label' => $sub->status_label,
            'is_active' => in_array($sub->status, ['trialing', 'active'], true),
            'type' => $sub->type,
            'price' => (float) $plan->price,
            'interval' => $plan->interval,
            'trial_ends_at' => $sub->trial_ends_at?->toIso8601String(),
            'current_period_ends_at' => $sub->current_period_ends_at?->toIso8601String(),
            'renewal_at' => $endsAt?->toIso8601String(),
            'canceled_at' => $sub->canceled_at?->toIso8601String(),
        ];
    }
}
