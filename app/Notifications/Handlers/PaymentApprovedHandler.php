<?php

namespace App\Notifications\Handlers;

use App\Contracts\NotificationHandlerInterface;
use App\Models\User;
use Illuminate\Support\Collection;

class PaymentApprovedHandler implements NotificationHandlerInterface
{
    public function recipients(array $payload): Collection
    {
        return User::where('id', $payload['user_id'])->get();
    }

    public function build(array $payload): array
    {
        return [
            'title' => 'Payment Approved',
            'body' => "Your payment of {$payload['amount']} for {$payload['plan_name']} has been approved. Your subscription is now active.",
            'data' => ['payment_id' => $payload['payment_id']],
            'action_url' => '/subscription',
            'mail' => false,
        ];
    }
}
