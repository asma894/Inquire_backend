<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Subscription;

/**
 * Decides whether a subscription is "expiring soon" and, if so, sends the
 * reminder notification (deduped). Shared by the daily command and the admin
 * panel (so changing/extending an expiry date can fire the reminder at once).
 */
class SubscriptionReminderService
{
    /** Remind at these many days before the end. Most urgent first. */
    public const THRESHOLDS = [3, 1];

    /** Run the check for every relevant subscription. Returns count sent. */
    public function remindAll(): int
    {
        $sent = 0;
        Subscription::whereIn('status', ['trialing', 'active', 'canceled'])
            ->with('plan')
            ->each(function (Subscription $sub) use (&$sent) {
                if ($this->remind($sub)) {
                    $sent++;
                }
            });

        return $sent;
    }

    /**
     * Send the expiry reminder for a single subscription if it's within a
     * threshold window and hasn't already been reminded at that threshold.
     * Returns true if a notification was dispatched.
     */
    public function remind(Subscription $sub): bool
    {
        $endsAt = $this->effectiveEndsAt($sub);
        if (! $endsAt || $endsAt->isPast()) {
            return false;
        }

        $daysLeft = (int) ceil(now()->diffInHours($endsAt, false) / 24);

        // Most urgent threshold this sub currently falls within
        $threshold = null;
        foreach (self::THRESHOLDS as $t) {
            if ($daysLeft <= $t) {
                $threshold = $t;
            }
        }
        if ($threshold === null) {
            return false; // not close enough yet
        }

        // De-dup: one notification per (subscription, threshold)
        $already = AppNotification::where('user_id', $sub->user_id)
            ->where('type', 'subscription_expiring')
            ->where('data->subscription_id', $sub->id)
            ->where('data->threshold', $threshold)
            ->exists();
        if ($already) {
            return false;
        }

        $kind = match ($sub->status) {
            'trialing' => 'trial',
            'canceled' => 'canceled',
            default => 'renewal',
        };

        NotificationService::dispatch('subscription_expiring', [
            'user_id' => $sub->user_id,
            'subscription_id' => $sub->id,
            'threshold' => $threshold,
            'kind' => $kind,
            'plan_name' => $sub->plan?->name ?? 'subscription',
            'days_left' => $daysLeft,
        ]);

        return true;
    }

    /**
     * The end date that matters for this subscription's state. A canceled trial
     * keeps its date in trial_ends_at (no billing period), so fall back to it.
     */
    private function effectiveEndsAt(Subscription $sub): ?\Carbon\Carbon
    {
        return match ($sub->status) {
            'trialing' => $sub->trial_ends_at,
            'active' => $sub->current_period_ends_at,
            'canceled' => $sub->current_period_ends_at ?? $sub->trial_ends_at,
            default => null,
        };
    }
}
