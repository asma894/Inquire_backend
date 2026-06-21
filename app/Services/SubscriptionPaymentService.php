<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Carbon\Carbon;

class SubscriptionPaymentService
{
    public function __construct(
        private readonly PlanResolver $planResolver,
    ) {}

    public function resolvePlan(mixed $planId): ?Plan
    {
        return $this->planResolver->resolveActive($planId);
    }

    /**
     * Cancel trialing, active, or pending subscriptions before a new purchase.
     */
    public function cancelPendingSubscriptions(User $user): void
    {
        $user->subscriptions()
            ->whereIn('status', ['trialing', 'active', 'pending'])
            ->update(['status' => 'canceled', 'canceled_at' => now()]);
    }

    /**
     * Mock / manual card flow (existing behaviour).
     *
     * @return array{subscription: Subscription, payment: Payment, immediate: bool}
     */
    public function submitMockPayment(User $user, Plan $plan, string $gateway, string $reference): array
    {
        $this->cancelPendingSubscriptions($user);

        $isTestCard = str_contains($reference, '4242') || $gateway === 'test';

        $subscription = Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'type' => 'paid',
            'status' => $isTestCard ? 'active' : 'pending',
            'starts_at' => now(),
            'current_period_ends_at' => $isTestCard ? $this->periodEndsAt($plan) : null,
        ]);

        $payment = Payment::create([
            'user_id' => $user->id,
            'subscription_id' => $subscription->id,
            'plan_id' => $plan->id,
            'amount' => $plan->price,
            'currency' => strtoupper(config('stripe.currency', 'usd')),
            'status' => $isTestCard ? 'completed' : 'pending',
            'gateway' => $gateway,
            'reference' => $reference,
        ]);

        return [
            'subscription' => $subscription,
            'payment' => $payment,
            'immediate' => $isTestCard,
        ];
    }

    /**
     * Activate subscription after Stripe PaymentIntent succeeded (Google Pay / card via Stripe).
     *
     * @param  array<string, mixed>|null  $gatewayPayload
     * @return array{subscription: Subscription, payment: Payment}
     */
    public function activateFromStripe(
        User $user,
        Plan $plan,
        string $paymentIntentId,
        ?array $gatewayPayload = null,
        string $gateway = 'stripe',
    ): array {
        $existing = Payment::query()
            ->where('reference', $paymentIntentId)
            ->where('gateway', $gateway)
            ->where('user_id', $user->id)
            ->whereIn('status', ['completed', 'approved'])
            ->first();

        if ($existing && $existing->subscription) {
            return [
                'subscription' => $existing->subscription->load('plan'),
                'payment' => $existing,
            ];
        }

        $this->cancelPendingSubscriptions($user);

        $subscription = Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'type' => 'paid',
            'status' => 'active',
            'starts_at' => now(),
            'current_period_ends_at' => $this->periodEndsAt($plan),
        ]);

        $payment = Payment::create([
            'user_id' => $user->id,
            'subscription_id' => $subscription->id,
            'plan_id' => $plan->id,
            'amount' => $plan->price,
            'currency' => strtoupper(config('stripe.currency', 'usd')),
            'status' => 'approved',
            'gateway' => $gateway,
            'reference' => $paymentIntentId,
            'gateway_payload' => $gatewayPayload ? json_encode($gatewayPayload) : null,
        ]);

        return [
            'subscription' => $subscription->load('plan'),
            'payment' => $payment,
        ];
    }

    public function periodEndsAt(Plan $plan): Carbon
    {
        return $plan->interval === 'year' ? now()->addYear() : now()->addMonth();
    }

    public function planResponse(Plan $plan): array
    {
        return [
            'name' => $plan->name,
            'price' => (float) $plan->price,
            'interval' => $plan->interval,
        ];
    }
}
