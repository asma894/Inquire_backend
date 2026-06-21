<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\User;
use RuntimeException;
use Stripe\Exception\ApiErrorException;
use Stripe\PaymentIntent;
use Stripe\StripeClient;

class StripePaymentService
{
    private ?StripeClient $client = null;

    public function isConfigured(): bool
    {
        return (bool) config('stripe.secret');
    }

    public function client(): StripeClient
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Stripe is not configured. Set STRIPE_SECRET in .env.');
        }

        return $this->client ??= new StripeClient(config('stripe.secret'));
    }

    /**
     * @return array{
     *   payment_intent_id: string,
     *   client_secret: string,
     *   publishable_key: string,
     *   amount: int,
     *   currency: string,
     *   merchant_country: string,
     *   google_pay_test_env: bool,
     * }
     */
    public function createPaymentIntent(User $user, Plan $plan): array
    {
        $currency = strtolower(config('stripe.currency', 'usd'));
        $amount = $this->amountInMinorUnits((float) $plan->price);

        if ($amount < 50) {
            throw new RuntimeException('Plan amount is too low for Stripe (minimum 0.50 USD).');
        }

        $intent = $this->client()->paymentIntents->create([
            'amount' => $amount,
            'currency' => $currency,
            'automatic_payment_methods' => ['enabled' => true],
            'metadata' => [
                'user_id' => (string) $user->id,
                'plan_id' => (string) $plan->id,
                'plan_slug' => $plan->slug,
            ],
        ]);

        return [
            'payment_intent_id' => $intent->id,
            'client_secret' => $intent->client_secret,
            'publishable_key' => config('stripe.key'),
            'amount' => $amount,
            'currency' => $currency,
            'merchant_country' => config('stripe.merchant_country', 'US'),
            'google_pay_test_env' => config('stripe.google_pay_test_env', true),
            'google_pay_test_group_url' => config('stripe.google_pay_test_group_url'),
        ];
    }

    /**
     * @throws ApiErrorException
     */
    public function retrievePaymentIntent(string $paymentIntentId): PaymentIntent
    {
        return $this->client()->paymentIntents->retrieve($paymentIntentId);
    }

    public function assertIntentBelongsToUser(PaymentIntent $intent, User $user, Plan $plan): void
    {
        $metaUserId = $intent->metadata['user_id'] ?? null;
        $metaPlanId = $intent->metadata['plan_id'] ?? null;

        if ((string) $metaUserId !== (string) $user->id) {
            throw new RuntimeException('Payment does not belong to this user.');
        }

        if ((string) $metaPlanId !== (string) $plan->id) {
            throw new RuntimeException('Payment plan mismatch.');
        }

        $expectedAmount = $this->amountInMinorUnits((float) $plan->price);
        if ((int) $intent->amount !== $expectedAmount) {
            throw new RuntimeException('Payment amount mismatch.');
        }
    }

    public function amountInMinorUnits(float $amount): int
    {
        return (int) round($amount * 100);
    }

    public function publicConfig(): array
    {
        $publishableKey = (string) config('stripe.key');

        return [
            'publishable_key' => $publishableKey,
            'currency' => strtolower(config('stripe.currency', 'usd')),
            'merchant_country' => config('stripe.merchant_country', 'US'),
            'merchant_display_name' => config('stripe.merchant_display_name', 'AdminView'),
            'google_pay_test_env' => config('stripe.google_pay_test_env', true),
            'google_pay_test_group_url' => config('stripe.google_pay_test_group_url'),
            'enabled' => $this->isConfigured(),
            'stripe_test_mode' => str_starts_with($publishableKey, 'pk_test_'),
            'payment_flow' => [
                'primary_button' => 'pay_securely',
                'use_stripe_payment_sheet' => true,
                'google_pay_inside_sheet' => true,
                'mock_card_endpoint_post_auth' => false,
            ],
        ];
    }
}
