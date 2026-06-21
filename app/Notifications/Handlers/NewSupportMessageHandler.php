<?php

namespace App\Notifications\Handlers;

use App\Contracts\NotificationHandlerInterface;
use App\Models\User;
use Illuminate\Support\Collection;

class NewSupportMessageHandler implements NotificationHandlerInterface
{
    /**
     * Notify the sender's specific admin + all superadmins.
     * Pass 'sender_admin_id' in payload to scope to the right workspace.
     */
    public function recipients(array $payload): Collection
    {
        return User::where(function ($q) use ($payload) {
            $q->where('role', 'superadmin');
            if (! empty($payload['sender_admin_id'])) {
                $q->orWhere(fn ($q2) => $q2->where('signup_method', 'admin')
                    ->where('id', $payload['sender_admin_id']));
            } else {
                $q->orWhere('signup_method', 'admin');
            }
        })
            ->where('status', 'active')
            ->get();
    }

    public function build(array $payload): array
    {
        // $payload = ['ticket_id' => int, 'ticket_subject' => string, 'sender_name' => string]
        return [
            'title' => 'New Support Message',
            'body' => "{$payload['sender_name']} sent a message on ticket #{$payload['ticket_id']}: \"{$payload['ticket_subject']}\"",
            'data' => [
                'ticket_id' => $payload['ticket_id'],
            ],
            'action_url' => "/support/{$payload['ticket_id']}",
            'mail' => false, // set true if you want email too
        ];
    }
}
