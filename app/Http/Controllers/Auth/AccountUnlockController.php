<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\FailedLoginAttempt;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AccountUnlockController extends Controller
{
    public function unlock(Request $request, User $user): RedirectResponse
    {
        if (! $request->hasValidSignature()) {
            return redirect()->route('login')
                ->withErrors(['email' => 'This unlock link is invalid or has expired. Please contact your administrator.']);
        }

        if (! $user->isLocked()) {
            return redirect()->route('login')
                ->with('status', 'Your account is already active. You can sign in.');
        }

        $user->resetLoginAttempts();
        FailedLoginAttempt::where('email', $user->email)->delete();
        AuditLog::record('user.self_unlocked', $user, ['method' => 'email_link']);

        return redirect()->route('login')
            ->with('status', 'Your account has been unlocked successfully. You can now sign in.');
    }
}
