<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class UpdateLastActive
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        // Update last_active_at for authenticated API users
        if ($request->user()) {
            $request->user()->update(['last_active_at' => now()]);
        }

        return $response;
    }
}
