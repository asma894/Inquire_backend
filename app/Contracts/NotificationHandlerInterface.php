<?php

namespace App\Contracts;

interface NotificationHandlerInterface
{
    /**
     * Return the list of users who should receive this notification.
     *
     * @return \Illuminate\Support\Collection<\App\Models\User>
     */
    public function recipients(array $payload): \Illuminate\Support\Collection;

    /**
     * Build the notification content.
     * Must return array with keys: title, body, data (optional), action_url (optional), mail (bool)
     */
    public function build(array $payload): array;
}
