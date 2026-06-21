<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SubscriptionPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentApiController extends Controller
{
    public function __construct(
        private readonly SubscriptionPaymentService $payments,
    ) {}

    /**
     * POST /api/payments
     * Mock / manual card flow (sandbox 4242 auto-approves).
     *
     * Body: { "plan_id": "pro" | "business", "gateway": "test" | "card", "reference": "..." }
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'plan_id' => ['required'],
            'gateway' => ['nullable', 'string', 'max:50'],
            'reference' => ['nullable', 'string', 'max:255'],
        ]);

        $plan = $this->payments->resolvePlan($request->plan_id);

        if (! $plan) {
            return response()->json(['message' => 'Plan not found.'], 422);
        }

        $reference = $request->input('reference', 'mock_'.uniqid());
        $gateway = $request->input('gateway', 'card');

        $result = $this->payments->submitMockPayment(
            $request->user(),
            $plan,
            $gateway,
            $reference,
        );

        if ($result['immediate']) {
            return response()->json([
                'message' => 'Payment successful. Your subscription is now active.',
                'payment_id' => $result['payment']->id,
                'status' => 'active',
                'plan' => $this->payments->planResponse($plan),
            ], 201);
        }

        return response()->json([
            'message' => 'Payment submitted and pending approval.',
            'payment_id' => $result['payment']->id,
            'status' => 'pending',
            'plan' => $this->payments->planResponse($plan),
        ], 201);
    }
}
