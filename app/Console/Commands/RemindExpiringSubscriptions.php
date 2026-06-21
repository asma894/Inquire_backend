<?php

namespace App\Console\Commands;

use App\Services\SubscriptionReminderService;
use Illuminate\Console\Command;

class RemindExpiringSubscriptions extends Command
{
    protected $signature = 'subscriptions:remind-expiring';

    protected $description = 'Notify users whose trial / subscription is about to end (or renew)';

    public function handle(SubscriptionReminderService $reminders): void
    {
        $sent = $reminders->remindAll();

        $this->info($sent === 0 ? 'No expiring subscriptions to remind.' : "Done. {$sent} reminder(s) sent.");
    }
}
