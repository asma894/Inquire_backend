<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // Render terminates SSL at its proxy and forwards plain HTTP to the
        // container. Force HTTPS in production so generated asset/URLs are
        // https and don't get blocked by the browser as mixed content.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        \App\Services\NotificationService::boot();
        Password::defaults(function () {
            return Password::min(8);
        });
    }
}
