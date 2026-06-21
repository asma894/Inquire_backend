<?php

namespace App\Services;

use App\Contracts\NotificationHandlerInterface;
use App\Events\NotificationSent;
use App\Models\AppNotification;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    /**
     * Registry of event type → handler class.
     * To add a new notification type, just register it here.
     */
    private static array $handlers = [];

    public static function boot(): void
    {
        static::register('new_support_message', \App\Notifications\Handlers\NewSupportMessageHandler::class);
        static::register('failed_login', \App\Notifications\Handlers\FailedLoginHandler::class);
        static::register('unread_ticket_reminder', \App\Notifications\Handlers\UnrepliedTicketReminderHandler::class);
        static::register('subscription_expiring', \App\Notifications\Handlers\SubscriptionExpiringHandler::class);
    }

    public static function register(string $type, string $handlerClass): void
    {
        static::$handlers[$type] = $handlerClass;
    }

    /**
     * Dispatch a notification event.
     *
     * @param  string  $type  e.g. 'new_support_message'
     * @param  array  $payload  arbitrary data passed to the handler
     */
    public static function dispatch(string $type, array $payload = []): void
    {
        if (! isset(static::$handlers[$type])) {
            Log::warning("NotificationService: no handler registered for [{$type}]");

            return;
        }

        /** @var NotificationHandlerInterface $handler */
        $handler = app(static::$handlers[$type]);
        $recipients = $handler->recipients($payload);
        $data = $handler->build($payload);

        foreach ($recipients as $user) {
            // Respect the recipient's notification preference.
            if (! $user->notifications_enabled) {
                continue;
            }

            $notification = AppNotification::create([
                'user_id' => $user->id,
                'type' => $type,
                'title' => $data['title'],
                'body' => $data['body'],
                'data' => $data['data'] ?? null,
                'action_url' => $data['action_url'] ?? null,
                'is_read' => false,
            ]);

            // Broadcast real-time to admin panel
            broadcast(new NotificationSent($notification, $user))->toOthers();

            // Send mail/other channels if handler requests it
            if (! empty($data['mail'])) {
                $user->notify(new \App\Notifications\GenericNotification(
                    $data['title'],
                    $data['body'],
                    $data['action_url'] ?? null,
                ));
            }
        }
    }

    /**
     * Mark notifications as read for a user.
     */
    public static function markAllRead(int $userId): void
    {
        AppNotification::where('user_id', $userId)
            ->where('is_read', false)
            ->update(['is_read' => true]);
    }

    /**
     * Get unread count for a user.
     */
    public static function unreadCount(int $userId): int
    {
        return AppNotification::where('user_id', $userId)
            ->where('is_read', false)
            ->count();
    }
}
