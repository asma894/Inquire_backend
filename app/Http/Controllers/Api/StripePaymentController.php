<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\StripePaymentService;
use App\Services\SubscriptionPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Stripe\Exception\ApiErrorException;

class StripePaymentController extends Controller
{
    public function __construct(
        private readonly StripePaymentService $stripe,
        private readonly SubscriptionPaymentService $payments,
    ) {}

    /**
     * GET /api/payments/stripe/config
     * Public config for Flutter (publishable key, Google Pay test flags).
     */
    public function config(): JsonResponse
    {
        if (! $this->stripe->isConfigured()) {
            return response()->json([
                'message' => 'Stripe is not configured on the server.',
                'enabled' => false,
            ], 503);
        }

        return response()->json($this->stripe->publicConfig());
    }

    /**
     * POST /api/payments/stripe/intent
     * Body: { "plan_id": "pro" | 2 }
     *
     * Creates a Stripe PaymentIntent for Payment Sheet + Google Pay.
     */
    public function createIntent(Request $request): JsonResponse
    {
        if (! $this->stripe->isConfigured()) {
            return response()->json(['message' => 'Stripe is not configured.'], 503);
        }

        $request->validate([
            'plan_id' => ['required'],
        ]);

        $plan = $this->payments->resolvePlan($request->plan_id);
        if (! $plan) {
            return response()->json(['message' => 'Plan not found.'], 422);
        }

        if ((float) $plan->price <= 0) {
            return response()->json(['message' => 'This plan is free and does not require payment.'], 422);
        }

        try {
            $payload = $this->stripe->createPaymentIntent($request->user(), $plan);

            return response()->json([
                'message' => 'Payment intent created.',
                'plan' => $this->payments->planResponse($plan),
                ...$payload,
            ], 201);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (ApiErrorException $e) {
            return response()->json([
                'message' => 'Stripe error: '.$e->getMessage(),
            ], 502);
        }
    }

    /**
     * POST /api/payments/stripe/confirm
     * Body: { "plan_id": "pro", "payment_intent_id": "pi_..." }
     *
     * Verifies PaymentIntent status with Stripe, then activates subscription.
     */
    public function confirm(Request $request): JsonResponse
    {
        if (! $this->stripe->isConfigured()) {
            return response()->json(['message' => 'Stripe is not configured.'], 503);
        }

        $request->validate([
            'plan_id' => ['required'],
            'payment_intent_id' => ['required', 'string', 'starts_with:pi_'],
            'gateway' => ['nullable', 'string', 'in:stripe,google_pay'],
        ]);

        $user = $request->user();
        $plan = $this->payments->resolvePlan($request->plan_id);

        if (! $plan) {
            return response()->json(['message' => 'Plan not found.'], 422);
        }

        try {
            $intent = $this->stripe->retrievePaymentIntent($request->payment_intent_id);
            $this->stripe->assertIntentBelongsToUser($intent, $user, $plan);

            if ($intent->status !== 'succeeded') {
                return response()->json([
                    'message' => 'Payment not completed yet.',
                    'status' => $intent->status,
                ], 402);
            }

            $result = $this->payments->activateFromStripe(
                $user,
                $plan,
                $intent->id,
                $intent->toArray(),
                $request->input('gateway', 'stripe'),
            );

            return response()->json([
                'message' => 'Payment successful. Your subscription is now active.',
                'payment_id' => $result['payment']->id,
                'status' => 'active',
                'plan' => $this->payments->planResponse($plan),
            ], 201);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (ApiErrorException $e) {
            return response()->json([
                'message' => 'Stripe error: '.$e->getMessage(),
            ], 502);
        }
    }
}
