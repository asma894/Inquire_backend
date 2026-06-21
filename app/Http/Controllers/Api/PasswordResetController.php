<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PasswordResetController extends Controller
{
    /**
     * GET /reset-password/{token}?email=xxx
     * Shows the reset form (web page, opened from email link)
     */
    public function showForm(Request $request, string $token)
    {
        return view('pages.auth.mobile-reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    /**
     * POST /reset-password
     * Handles the form submission
     */
    public function reset(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->setRememberToken(Str::random(60));

                $user->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return view('pages.auth.mobile-reset-password', [
                'token' => '',
                'email' => $request->email,
                'success' => true,
            ]);
        }

        return back()->withErrors([
            'email' => __($status),
        ])->withInput(['email' => $request->email, 'token' => $request->token]);
    }
}
