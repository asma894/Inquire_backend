<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\SubscriptionReminderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    // ── Index — all users with their subscription ─────────────────────────────

    public function index(Request $request): View
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $query = User::with(['activeSubscription.plan'])
            ->whereHas('subscriptions');

        if ($search = $request->input('search')) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
            );
        }

        if ($status = $request->input('status')) {
            $query->whereHas('subscriptions', fn ($q) => $q->where('status', $status));
        }

        if ($plan = $request->input('plan')) {
            $query->whereHas('activeSubscription.plan', fn ($q) => $q->where('slug', $plan));
        }

        $users = $query->latest()->paginate(25)->withQueryString();
        $plans = Plan::active()->ordered()->get();

        return view('pages.subscriptions.index', [
            'title' => 'Subscriptions',
            'users' => $users,
            'plans' => $plans,
            'statuses' => ['trialing', 'active', 'pending', 'canceled', 'expired'],
        ]);
    }

    // ── Show — single user subscription detail + history ─────────────────────

    public function show(User $user): View
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $user->load([
            'subscriptions.plan',
            'subscriptions.payments.plan',
            'subscriptions.payments.reviewer',
            'activeSubscription.plan',
        ]);

        $plans = Plan::active()->ordered()->get();

        return view('pages.subscriptions.show', [
            'title' => "{$user->name} — Subscription",
            'user' => $user,
            'plans' => $plans,
        ]);
    }

    // ── Change plan ───────────────────────────────────────────────────────────

    public function changePlan(Request $request, User $user): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $data = $request->validate([
            'plan_id' => ['required', 'exists:plans,id'],
            'type' => ['required', 'in:trial,paid'],
            'status' => ['required', 'in:trialing,active,pending,canceled,expired'],
            'expires_at' => ['nullable', 'date', 'after:today'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $plan = Plan::findOrFail($data['plan_id']);

        // Cancel any existing active subscription
        $user->subscriptions()
            ->whereIn('status', ['trialing', 'active'])
            ->update(['status' => 'canceled', 'canceled_at' => now()]);

        $isTrial = $data['type'] === 'trial';
        $expiresAt = $data['expires_at'] ? \Carbon\Carbon::parse($data['expires_at']) : now()->addMonth();

        $subscription = Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'type' => $data['type'],
            'status' => $data['status'],
            'starts_at' => now(),
            'trial_ends_at' => $isTrial ? $expiresAt : null,
            'current_period_ends_at' => $isTrial ? null : $expiresAt,
            'notes' => $data['notes'] ?? null,
            'updated_by' => auth()->id(),
        ]);

        AuditLog::record('subscription_plan_changed', $user, [
            'plan' => $plan->name,
            'type' => $data['type'],
            'status' => $data['status'],
        ]);

        if ($data['status'] === 'expired') {
            NotificationService::dispatch('subscription_expired', [
                'user_id' => $user->id,
                'plan_name' => $plan->name,
            ]);
        } else {
            // If the new expiry date is within the reminder window, notify now.
            app(SubscriptionReminderService::class)->remind($subscription);
        }

        return redirect()->route('subscriptions.show', $user)
            ->with('success', "Plan changed to {$plan->name} ({$data['type']}).");
    }

    // ── Extend subscription ───────────────────────────────────────────────────

    public function extend(Request $request, User $user): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $data = $request->validate([
            'days' => ['required', 'integer', 'min:1', 'max:3650'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $sub = $user->activeSubscription;

        if (! $sub) {
            return back()->with('error', 'No active subscription found.');
        }

        $field = $sub->is_trialing ? 'trial_ends_at' : 'current_period_ends_at';
        $base = $sub->$field ?? now();

        $sub->update([
            $field => $base->addDays($data['days']),
            'notes' => $data['notes'] ?? $sub->notes,
            'updated_by' => auth()->id(),
        ]);

        AuditLog::record('subscription_extended', $user, [
            'days' => $data['days'],
            'until' => $sub->fresh()->$field->toDateString(),
        ]);

        // New end date may land within the reminder window — notify now if so.
        app(SubscriptionReminderService::class)->remind($sub->fresh());

        return redirect()->route('subscriptions.show', $user)
            ->with('success', "Subscription extended by {$data['days']} days.");
    }

    // ── Cancel subscription ───────────────────────────────────────────────────

    public function cancel(Request $request, User $user): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $sub = $user->activeSubscription;

        if (! $sub) {
            return back()->with('error', 'No active subscription found.');
        }

        $sub->update([
            'status' => 'canceled',
            'canceled_at' => now(),
            'notes' => $request->input('notes'),
            'updated_by' => auth()->id(),
        ]);

        AuditLog::record('subscription_canceled', $user);

        return redirect()->route('subscriptions.show', $user)
            ->with('success', 'Subscription canceled.');
    }
}
