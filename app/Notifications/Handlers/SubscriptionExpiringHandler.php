<?php

namespace App\Notifications\Handlers;

use App\Contracts\NotificationHandlerInterface;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Reminds a user that their trial / subscription is about to end (or renew).
 *
 * Expected payload:
 *   user_id, subscription_id, threshold (days),
 *   kind ('trial' | 'canceled' | 'renewal'), plan_name, days_left
 */
class SubscriptionExpiringHandler implements NotificationHandlerInterface
{
    public function recipients(array $payload): Collection
    {
        $user = User::find($payload['user_id'] ?? null);

        return $user ? collect([$user]) : collect();
    }

    public function build(array $payload): array
    {
        $days = (int) ($payload['days_left'] ?? 0);
        $plan = $payload['plan_name'] ?? 'plan';
        $when = $days <= 1 ? 'tomorrow' : "in {$days} days";

        [$title, $body] = match ($payload['kind'] ?? 'trial') {
            'trial' => [
                '⏳ Your free trial ends '.($days <= 1 ? 'tomorrow' : 'soon'),
                "Your {$plan} trial ends {$when}. Subscribe now to keep unlimited datasets, AI queries and exports — otherwise you'll move to the free plan.",
            ],
            'canceled' => [
                '🔔 Your subscription is ending',
                "Your {$plan} access ends {$when}. Resubscribe to avoid losing unlimited features.",
            ],
            default => [ // renewal
                '🔁 Your subscription renews '.($days <= 1 ? 'tomorrow' : 'soon'),
                "Your {$plan} subscription renews {$when}. No action needed — we just wanted to give you a heads-up.",
            ],
        };

        return [
            'title' => $title,
            'body' => $body,
            'data' => [
                'subscription_id' => $payload['subscription_id'] ?? null,
                'threshold' => $payload['threshold'] ?? null,
                'kind' => $payload['kind'] ?? 'trial',
            ],
            'action_url' => '/pricing',
            'mail' => true,
        ];
    }
}
