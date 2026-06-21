<?php

namespace App\Notifications\Handlers;

use App\Contracts\NotificationHandlerInterface;
use App\Models\User;
use Illuminate\Support\Collection;

class PaymentRejectedHandler implements NotificationHandlerInterface
{
    public function recipients(array $payload): Collection
    {
        return User::where('id', $payload['user_id'])->get();
    }

    public function build(array $payload): array
    {
        return [
            'title' => 'Payment Not Approved',
            'body' => "Your payment for {$payload['plan_name']} was not approved. Reason: {$payload['reason']}",
            'data' => ['payment_id' => $payload['payment_id']],
            'action_url' => '/subscription',
            'mail' => false,
        ];
    }
}
