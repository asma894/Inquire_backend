<?php

namespace App\Notifications\Handlers;

use App\Contracts\NotificationHandlerInterface;
use App\Models\User;
use Illuminate\Support\Collection;

class AccountLockedHandler implements NotificationHandlerInterface
{
    public function recipients(array $payload): Collection
    {
        return User::where('role', 'superadmin')
            ->where('status', 'active')
            ->get();
    }

    public function build(array $payload): array
    {
        return [
            'title' => 'Account Locked',
            'body' => "{$payload['user_name']} ({$payload['email']}) was locked after too many failed login attempts from IP {$payload['ip_address']}.",
            'data' => ['user_id' => $payload['user_id']],
            'action_url' => "/users/{$payload['user_id']}/edit",
            'mail' => false,
        ];
    }
}
