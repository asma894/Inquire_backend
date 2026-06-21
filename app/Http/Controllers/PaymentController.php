<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\Subscription;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    // ── Index ─────────────────────────────────────────────────────────────────

    public function index(Request $request): View
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $query = Payment::with(['user', 'plan', 'reviewer'])
            ->latest();

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($search = $request->input('search')) {
            $query->whereHas('user', fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
            );
        }

        $payments = $query->paginate(25)->withQueryString();
        $pendingCount = Payment::pending()->count();

        return view('pages.payments.index', [
            'title' => 'Payments',
            'payments' => $payments,
            'pendingCount' => $pendingCount,
        ]);
    }

    // ── Approve ───────────────────────────────────────────────────────────────

    public function approve(Request $request, Payment $payment): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        if ($payment->status !== 'pending') {
            return back()->with('error', 'Only pending payments can be approved.');
        }

        $data = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $payment->update([
            'status' => 'approved',
            'admin_notes' => $data['admin_notes'] ?? null,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        // Activate the linked subscription (if any) or create one
        $this->activateSubscriptionForPayment($payment);

        AuditLog::record('payment_approved', $payment->user, [
            'payment_id' => $payment->id,
            'amount' => $payment->amount_label,
            'plan' => $payment->plan->name,
        ]);

        NotificationService::dispatch('payment_approved', [
            'user_id' => $payment->user->id,
            'payment_id' => $payment->id,
            'plan_name' => $payment->plan->name,
            'amount' => $payment->amount_label,
        ]);

        return back()->with('success', 'Payment approved and subscription activated.');
    }

    // ── Reject ────────────────────────────────────────────────────────────────

    public function reject(Request $request, Payment $payment): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        if ($payment->status !== 'pending') {
            return back()->with('error', 'Only pending payments can be rejected.');
        }

        $data = $request->validate([
            'admin_notes' => ['required', 'string', 'max:500'],
        ]);

        $payment->update([
            'status' => 'rejected',
            'admin_notes' => $data['admin_notes'],
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        // Revert linked subscription to pending if it exists
        if ($payment->subscription) {
            $payment->subscription->update(['status' => 'pending']);
        }

        AuditLog::record('payment_rejected', $payment->user, [
            'payment_id' => $payment->id,
            'reason' => $data['admin_notes'],
        ]);

        NotificationService::dispatch('payment_rejected', [
            'user_id' => $payment->user->id,
            'payment_id' => $payment->id,
            'plan_name' => $payment->plan->name,
            'reason' => $data['admin_notes'],
        ]);

        return back()->with('success', 'Payment rejected.');
    }

    // ── Private: activate subscription after payment approved ─────────────────

    private function activateSubscriptionForPayment(Payment $payment): void
    {
        $user = $payment->user;
        $plan = $payment->plan;
        $endsAt = $plan->interval === 'year' ? now()->addYear() : now()->addMonth();

        if ($payment->subscription) {
            $payment->subscription->update([
                'status' => 'active',
                'current_period_ends_at' => $endsAt,
                'updated_by' => auth()->id(),
            ]);

            return;
        }

        // Cancel any existing active/trialing subscription
        $user->subscriptions()
            ->whereIn('status', ['trialing', 'active'])
            ->update(['status' => 'canceled', 'canceled_at' => now()]);

        $subscription = Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'type' => 'paid',
            'status' => 'active',
            'starts_at' => now(),
            'current_period_ends_at' => $endsAt,
            'updated_by' => auth()->id(),
        ]);

        $payment->update(['subscription_id' => $subscription->id]);
    }
}
