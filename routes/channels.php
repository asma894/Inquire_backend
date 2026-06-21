<?php

use Illuminate\Support\Facades\Broadcast;

// Support ticket channel — only the ticket owner or an admin can listen
Broadcast::channel('support.ticket.{ticketId}', function ($user, $ticketId) {
    $ticket = \App\Models\SupportTicket::find($ticketId);
    if (! $ticket) {
        return false;
    }

    return $user->id === $ticket->user_id
        || $user->role === 'superadmin'
        || $user->signup_method === 'admin';
});

// Personal notification channel — only the recipient can listen
Broadcast::channel('notifications.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});
