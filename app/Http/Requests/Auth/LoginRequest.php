<?php

namespace App\Http\Requests\Auth;

use App\Mail\AccountLockedMail;
use App\Models\FailedLoginAttempt;
use App\Models\SecuritySetting;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    public function authenticate(): void
    {
        $email = $this->string('email')->lower()->toString();
        $user = User::where('email', $email)->first();

        $policy = SecuritySetting::current();

        // ── Already locked ────────────────────────────────────────────────
        if ($user && $user->isLocked()) {
            // Temporary lockouts expire on their own after the configured delay.
            if ($policy->isTemporary()
                && $user->locked_at?->addMinutes($policy->lockout_duration_minutes)->isPast()) {
                $user->resetLoginAttempts();
                FailedLoginAttempt::where('email', $email)->delete();
            } else {
                throw ValidationException::withMessages([
                    'email' => 'Your account is locked. Check your email for an unlock link or contact your administrator.',
                ]);
            }
        }

        $credentials = [
            'email' => $email,
            'password' => $this->string('password')->toString(),
        ];

        // ── Attempt login ─────────────────────────────────────────────────
        if (! Auth::attempt($credentials, $this->boolean('remember'))) {

            if ($user) {
                FailedLoginAttempt::create([
                    'email' => $email,
                    'ip_address' => $this->ip(),
                    'attempted_at' => now(),
                ]);

                // Lockout disabled by policy → never lock, just reject.
                if (! $policy->lockout_enabled) {
                    throw ValidationException::withMessages([
                        'email' => 'Invalid credentials.',
                    ]);
                }

                $recentCount = FailedLoginAttempt::where('email', $email)
                    ->where('attempted_at', '>=', now()->subMinutes($policy->window_minutes))
                    ->count();

                if ($recentCount >= $policy->max_attempts) {
                    $user->lockAccount();
                    Mail::to($user->email)->queue(new AccountLockedMail($user, $this->ip()));
                    NotificationService::dispatch('account_locked', [
                        'user_id' => $user->id,
                        'user_name' => $user->name,
                        'email' => $user->email,
                        'ip_address' => $this->ip(),
                    ]);

                    throw ValidationException::withMessages([
                        'email' => 'Your account has been locked after too many failed attempts. Check your email for an unlock link.',
                    ]);
                }

                $remaining = max(0, $policy->max_attempts - $recentCount);
                throw ValidationException::withMessages([
                    'email' => "Invalid credentials. {$remaining} attempt(s) remaining before your account is locked.",
                ]);
            }

            throw ValidationException::withMessages([
                'email' => 'Invalid credentials.',
            ]);
        }

        // ── Success: clear lock and failed attempts ───────────────────────
        auth()->user()->resetLoginAttempts();
        FailedLoginAttempt::where('email', $email)->delete();
    }
}
