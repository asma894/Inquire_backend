<?php

namespace App\Notifications\Handlers;

use App\Contracts\NotificationHandlerInterface;
use App\Models\User;
use Illuminate\Support\Collection;

class UnrepliedTicketReminderHandler implements NotificationHandlerInterface
{
    public function recipients(array $payload): Collection
    {
        // Notify only superadmins
        return User::where('role', 'superadmin')
            ->where('status', 'active')
            ->get();
    }

    public function build(array $payload): array
    {
        return [
            'title' => '⏰ Unanswered Support Ticket',
            'body' => "Ticket #{$payload['ticket_id']} \"{$payload['ticket_subject']}\" from {$payload['user_name']} has had no admin reply for over 24 hours.",
            'data' => [
                'ticket_id' => $payload['ticket_id'],
            ],
            'action_url' => "/support/{$payload['ticket_id']}",
            'mail' => true,
        ];
    }
}
