<?php

namespace App\Http\Resources\Api;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
{
    /**
     * @param  Payment  $resource
     */
    public function toArray(Request $request): array
    {
        $payment = $this->resource;
        $currency = $payment->currency ?? 'USD';
        $amount = (float) $payment->amount;
        $normalizedStatus = $this->normalizeInvoiceStatus($payment->status);

        return [
            'id' => $payment->id,
            'date' => $payment->created_at->toIso8601String(),
            'amount' => $amount,
            'amount_label' => $currency.' '.number_format($amount, 2),
            'currency' => $currency,
            'status' => $normalizedStatus,
            'raw_status' => $payment->status,
            'plan_name' => $payment->plan?->name ?? 'Unknown Plan',
            'gateway' => $payment->gateway,
            'payment_method_label' => $this->paymentMethodLabel($payment->gateway),
            'reference' => $payment->reference,
            'pdf_url' => null,
        ];
    }

    private function normalizeInvoiceStatus(string $status): string
    {
        return match ($status) {
            'approved', 'completed' => 'paid',
            'rejected' => 'failed',
            default => $status,
        };
    }

    private function paymentMethodLabel(?string $gateway): string
    {
        return match ($gateway) {
            'google_pay' => 'Google Pay',
            'stripe' => 'Card (Stripe)',
            'test', 'card' => 'Test card',
            default => $gateway ? ucfirst(str_replace('_', ' ', $gateway)) : 'Payment',
        };
    }
}
