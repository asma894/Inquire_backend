<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\InvoiceResource;
use App\Http\Resources\Api\SubscriptionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    /**
     * GET /api/billing/invoices
     * Payment history for the authenticated user (mobile billing screen).
     */
    public function invoices(Request $request): JsonResponse
    {
        $payments = $request->user()
            ->payments()
            ->with('plan')
            ->latest()
            ->get();

        return response()->json([
            'data' => InvoiceResource::collection($payments)->resolve(),
        ]);
    }

    /**
     * GET /api/billing/summary
     * Current plan + latest invoice — useful for profile/settings header.
     */
    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();
        $sub = $user->activeSubscription()->with('plan')->first();

        // Only show the invoice that belongs to the active subscription so the
        // plan name in the invoice always matches the plan card above it.
        $latestPayment = $sub
            ? $user->payments()
                ->where('subscription_id', $sub->id)
                ->with('plan')
                ->latest()
                ->first()
            : $user->payments()->with('plan')->latest()->first();

        return response()->json([
            'subscription' => $sub ? (new SubscriptionResource($sub))->resolve() : null,
            'latest_invoice' => $latestPayment
                ? (new InvoiceResource($latestPayment))->resolve()
                : null,
            'invoice_count' => $user->payments()->count(),
        ]);
    }
}
