<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ── Check for unanswered support tickets every hour ───────────────────────────
Schedule::command('support:remind-unanswered')->hourly();

// ── Remind users whose trial / subscription is about to end ───────────────────
Schedule::command('subscriptions:remind-expiring')->dailyAt('09:00');
