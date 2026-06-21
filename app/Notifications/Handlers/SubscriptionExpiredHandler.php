<?php

namespace App\Notifications\Handlers;

use App\Contracts\NotificationHandlerInterface;
use App\Models\User;
use Illuminate\Support\Collection;

class SubscriptionExpiredHandler implements NotificationHandlerInterface
{
    public function recipients(array $payload): Collection
    {
        return User::where('id', $payload['user_id'])->get();
    }

    public function build(array $payload): array
    {
        return [
            'title' => 'Subscription Expired',
            'body' => "Your {$payload['plan_name']} subscription has expired. Renew to continue accessing all features.",
            'data' => ['plan_name' => $payload['plan_name']],
            'action_url' => '/plans',
            'mail' => false,
        ];
    }
}
