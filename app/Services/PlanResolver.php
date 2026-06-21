<?php

namespace App\Services;

use App\Models\Plan;

class PlanResolver
{
    /**
     * Resolve an active plan from numeric ID or slug (with mobile aliases).
     */
    public function resolveActive(mixed $planId): ?Plan
    {
        if (is_numeric($planId)) {
            return Plan::where('id', (int) $planId)->where('is_active', true)->first();
        }

        $slugMap = [
            'simple' => 'simple',
            'monthly' => 'simple',
            'yearly' => 'simple',
            'free' => 'simple',
            'trial' => 'simple',
            'basic' => 'simple',
            'pro' => 'pro',
            'business' => 'business',
        ];

        $slug = $slugMap[strtolower((string) $planId)] ?? strtolower((string) $planId);

        return Plan::where('slug', $slug)->where('is_active', true)->first();
    }
}
