<?php

namespace App\Providers;

use App\Notifications\Handlers\AccountLockedHandler;
use App\Notifications\Handlers\AdminRepliedHandler;
use App\Notifications\Handlers\FailedLoginHandler;
use App\Notifications\Handlers\NewSupportMessageHandler;
use App\Notifications\Handlers\PaymentApprovedHandler;
use App\Notifications\Handlers\PaymentRejectedHandler;
use App\Notifications\Handlers\SubscriptionExpiredHandler;
use App\Services\NotificationService;
use Illuminate\Support\ServiceProvider;

class NotificationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // ── Register all notification handlers here ────────────────────────────
        // To add a new type: NotificationService::register('your_type', YourHandler::class);

        NotificationService::register('new_support_message', NewSupportMessageHandler::class);
        NotificationService::register('admin_replied', AdminRepliedHandler::class);
        NotificationService::register('failed_login', FailedLoginHandler::class);
        NotificationService::register('payment_approved', PaymentApprovedHandler::class);
        NotificationService::register('payment_rejected', PaymentRejectedHandler::class);
        NotificationService::register('account_locked', AccountLockedHandler::class);
        NotificationService::register('subscription_expired', SubscriptionExpiredHandler::class);
    }
}
