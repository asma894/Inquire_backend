<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $plans = Plan::withCount('subscriptions')->ordered()->get();

        return view('pages.plans.index', [
            'title' => 'Plans',
            'plans' => $plans,
        ]);
    }

    public function edit(Plan $plan): View
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        return view('pages.plans.edit', [
            'title' => 'Edit Plan',
            'plan' => $plan,
        ]);
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'price' => ['required', 'numeric', 'min:0'],
            'interval' => ['required', 'in:month,year'],
            'is_trial_eligible' => ['boolean'],
            'is_active' => ['boolean'],
            'features' => ['nullable', 'array'],
            'features.*' => ['nullable'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $before = $plan->only(['name', 'price', 'interval', 'is_active', 'features']);

        $data['is_trial_eligible'] = $request->boolean('is_trial_eligible');
        $data['is_active'] = $request->boolean('is_active', true);

        $plan->update($data);

        AuditLog::record('plan_updated', $plan, [
            'before' => $before,
            'after' => $plan->only(array_keys($before)),
        ]);

        return redirect()->route('plans.index')
            ->with('success', "Plan \"{$plan->name}\" updated.");
    }

    public function toggleActive(Plan $plan): \Illuminate\Http\JsonResponse
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $plan->update(['is_active' => ! $plan->is_active]);

        AuditLog::record(
            $plan->is_active ? 'plan_activated' : 'plan_deactivated',
            $plan
        );

        return response()->json([
            'success' => true,
            'is_active' => $plan->is_active,
        ]);
    }
}
