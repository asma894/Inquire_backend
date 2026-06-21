<?php

namespace App\Notifications\Handlers;

use App\Contracts\NotificationHandlerInterface;
use App\Models\User;
use Illuminate\Support\Collection;

class FailedLoginHandler implements NotificationHandlerInterface
{
    /**
     * Notify the account owner whose login is being attempted.
     */
    public function recipients(array $payload): Collection
    {
        // $payload = ['email' => string]
        $user = User::where('email', $payload['email'])->first();

        return $user
            ? collect([$user])
            : collect();
    }

    public function build(array $payload): array
    {
        return [
            'title' => 'Suspicious Login Activity',
            'body' => "There have been 3 or more failed login attempts on your account ({$payload['email']}) from IP {$payload['ip']}. If this wasn't you, consider changing your password.",
            'data' => [
                'email' => $payload['email'],
                'ip' => $payload['ip'],
            ],
            'action_url' => '/profile',
            'mail' => true, // send email for security events
        ];
    }
}
