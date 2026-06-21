<?php

namespace App\Console\Commands;

use App\Models\SupportTicket;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class RemindUnansweredTickets extends Command
{
    protected $signature = 'support:remind-unanswered';

    protected $description = 'Notify superadmins of support tickets with no admin reply in 24h';

    public function handle(): void
    {
        // Find open/in_progress tickets where the last message
        // was sent by a mobile user more than 24h ago
        // and no admin/superadmin has replied since
        $tickets = SupportTicket::whereIn('status', ['open', 'in_progress'])
            ->where('updated_at', '<=', now()->subHours(24))
            ->with(['messages' => fn ($q) => $q->orderByDesc('created_at')->limit(10), 'user'])
            ->get()
            ->filter(function ($ticket) {
                // Get the latest message
                $lastMessage = $ticket->messages->first();

                if (! $lastMessage) {
                    return false;
                }

                // Check if last message is from a mobile user (not admin/superadmin)
                $sender = $lastMessage->sender;
                if (! $sender) {
                    return false;
                }

                $isFromMobileUser = ! in_array($sender->role, ['superadmin'])
                    && $sender->signup_method !== 'admin';

                // Last message must be from mobile user and older than 24h
                return $isFromMobileUser
                    && $lastMessage->created_at->lte(now()->subHours(24));
            });

        if ($tickets->isEmpty()) {
            $this->info('No unanswered tickets found.');

            return;
        }

        foreach ($tickets as $ticket) {
            NotificationService::dispatch('unread_ticket_reminder', [
                'ticket_id' => $ticket->id,
                'ticket_subject' => $ticket->subject,
                'user_name' => $ticket->user->name,
            ]);

            $this->info("Reminder sent for ticket #{$ticket->id}: {$ticket->subject}");
        }

        $this->info("Done. {$tickets->count()} reminder(s) sent.");
    }
}
