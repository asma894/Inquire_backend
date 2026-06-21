<?php

namespace App\Notifications\Handlers;

use App\Contracts\NotificationHandlerInterface;
use App\Models\SupportTicket;
use Illuminate\Support\Collection;

class AdminRepliedHandler implements NotificationHandlerInterface
{
    public function recipients(array $payload): Collection
    {
        $ticket = SupportTicket::find($payload['ticket_id']);

        return $ticket
            ? collect([$ticket->user])
            : collect();
    }

    public function build(array $payload): array
    {
        return [
            'title' => 'Support Reply',
            'body' => "An admin replied to your ticket: \"{$payload['ticket_subject']}\"",
            'data' => ['ticket_id' => $payload['ticket_id']],
            'action_url' => "/support/{$payload['ticket_id']}",
            'mail' => false,
        ];
    }
}
