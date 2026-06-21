<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResendOtpRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\VerifyEmailOtpRequest;
use App\Http\Requests\Auth\VerifyResetOtpRequest;
use App\Http\Resources\Api\SubscriptionResource;
use App\Mail\OtpMail;
use App\Models\FailedLoginAttempt;
use App\Models\PasswordResetOtp;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthApiController extends Controller
{
    // ── Helpers ────────────────────────────────────────────────────────────────

    private function generateOtp(): string
    {
        return (string) random_int(100000, 999999);
    }

    private function sendOtpMail(string $email, string $otp, string $type): void
    {
        Mail::to($email)->send(new OtpMail($otp, $type));
    }

    private function tooManyOtpAttempts(Request $request, string $prefix): bool
    {
        $key = $prefix.':'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return true;
        }
        RateLimiter::hit($key, 60);

        return false;
    }

    private function tooManyResendAttempts(string $email): bool
    {
        $key = 'resend-otp:'.$email;
        if (RateLimiter::tooManyAttempts($key, 3)) {
            return true;
        }
        RateLimiter::hit($key, 3600);

        return false;
    }

    // ── Check email ────────────────────────────────────────────────────────────

    public function checkEmail(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);
        $user = User::where('email', $request->email)->first();

        // An email-signup user who never verified is not a real account yet:
        // report it as non-existent so the app routes to create/verify, not
        // sign-in. (Social users have no email-verification step.)
        $unverifiedEmailSignup = $user
            && $user->signup_method === 'email'
            && ! $user->email_verified_at;
        $exists = $user !== null && ! $unverifiedEmailSignup;

        return response()->json([
            'exists' => $exists,
            'has_2fa' => $exists ? (bool) $user->two_factor_enabled : false,
        ]);
    }

    // ── Login ──────────────────────────────────────────────────────────────────

    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            // ── Track failed attempt ──────────────────────────────────────────
            FailedLoginAttempt::create([
                'email' => $request->email,
                'ip_address' => $request->ip(),
                'attempted_at' => now(),
            ]);

            // Count attempts within the admin-configured detection window
            $policy = \App\Models\SecuritySetting::current();
            $recentAttempts = FailedLoginAttempt::where('email', $request->email)
                ->where('attempted_at', '>=', now()->subMinutes($policy->window_minutes))
                ->count();
            \Log::info('Failed login attempt', [
                'email' => $request->email,
                'recentAttempts' => $recentAttempts,
                'time' => now(),
            ]);

            // Fire notification once the configured warning threshold is reached
            if ($recentAttempts >= $policy->warn_after_attempts) {
                NotificationService::dispatch('failed_login', [
                    'email' => $request->email,
                    'ip' => $request->ip(),
                ]);
            }

            throw ValidationException::withMessages([
                'email' => ['Invalid credentials.'],
            ]);
        }

        // Only enforce email verification for email-signup users
        if ($user->signup_method === 'email' && ! $user->email_verified_at) {
            return response()->json(['message' => 'Please verify your email.'], 403);
        }

        if ($user->two_factor_enabled) {
            $otp = $this->generateOtp();
            $user->update([
                'two_factor_otp' => Hash::make($otp),
                'two_factor_otp_expires_at' => now()->addMinutes(10),
            ]);
            $this->sendOtpMail($user->email, $otp, 'two_factor');

            return response()->json(['two_factor_required' => true]);
        }

        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->formatUser($user, $request),
        ]);
    }

    // ── Register ───────────────────────────────────────────────────────────────

    public function register(Request $request): JsonResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email'],
            'password' => ['required', 'min:8', 'confirmed'],
        ]);

        $existing = User::where('email', $request->email)->first();

        // A verified account (or a social account) genuinely owns this email.
        // An unverified email-signup is just an abandoned attempt — overwrite it
        // so the user isn't permanently locked out by their own half-finished
        // registration. The account only becomes real once the OTP is verified.
        if ($existing) {
            $reusable = $existing->signup_method === 'email' && ! $existing->email_verified_at;
            if (! $reusable) {
                throw ValidationException::withMessages([
                    'email' => ['The email has already been taken.'],
                ]);
            }
        }

        $otp = $this->generateOtp();

        $attributes = [
            'name' => $request->name,
            'password' => Hash::make($request->password),
            'status' => 'inactive',
            'email_otp' => Hash::make($otp),
            'email_otp_expires_at' => now()->addMinutes(10),
        ];

        if ($existing) {
            $existing->update($attributes);
            $user = $existing;
        } else {
            $user = User::create($attributes + [
                'email' => $request->email,
                'role' => 'user',
                'signup_method' => 'email',
            ]);
        }

        try {
            $this->sendOtpMail($user->email, $otp, 'email_verification');
        } catch (\Throwable $e) {
            \Log::error('Register verification mail failed: '.$e->getMessage());
        }

        return response()->json([
            'requires_email_verification' => true,
            'email' => $user->email,
        ], 201);
    }

    // ── Email verification ─────────────────────────────────────────────────────

    public function verifyEmail(VerifyEmailOtpRequest $request): JsonResponse
    {
        if ($this->tooManyOtpAttempts($request, 'verify-email')) {
            return response()->json(['message' => 'Too many attempts. Please wait.'], 429);
        }

        $user = User::where('email', $request->email)->first();

        if (! $user || ! $user->email_otp) {
            return response()->json(['message' => 'Invalid or expired code.'], 422);
        }

        if (! $user->email_otp_expires_at || $user->email_otp_expires_at->isPast()) {
            return response()->json(['message' => 'The verification code has expired.'], 422);
        }

        if (! Hash::check($request->otp, $user->email_otp)) {
            return response()->json(['message' => 'Invalid verification code.'], 422);
        }

        $user->update([
            'email_verified_at' => now(),
            'email_otp' => null,
            'email_otp_expires_at' => null,
            'status' => 'active',
        ]);

        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->formatUser($user, $request),
        ]);
    }

    public function resendEmailOtp(ResendOtpRequest $request): JsonResponse
    {
        if ($this->tooManyResendAttempts($request->email)) {
            return response()->json(['message' => 'Too many resend attempts. Try again in an hour.'], 429);
        }

        $user = User::where('email', $request->email)
            ->whereNull('email_verified_at')
            ->first();

        if ($user) {
            $otp = $this->generateOtp();
            $user->update([
                'email_otp' => Hash::make($otp),
                'email_otp_expires_at' => now()->addMinutes(10),
            ]);
            $this->sendOtpMail($user->email, $otp, 'email_verification');
        }

        return response()->json(['message' => 'If that email exists and is unverified, a new code has been sent.']);
    }

    // ── Forgot password ────────────────────────────────────────────────────────

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        $user = User::where('email', $request->email)->first();

        if ($user) {
            $otp = $this->generateOtp();

            PasswordResetOtp::where('email', $request->email)->delete();

            PasswordResetOtp::create([
                'email' => $request->email,
                'otp' => Hash::make($otp),
                'expires_at' => now()->addMinutes(10),
            ]);

            try {
                $this->sendOtpMail($user->email, $otp, 'password_reset');
            } catch (\Throwable $e) {
                \Log::error('Forgot-password mail failed: '.$e->getMessage());
                // OTP is stored; mail failure does not block the response
            }

            return response()->json(['message' => 'If that email exists, a reset code has been sent.']);
        }

        return response()->json(['message' => 'If that email exists, a reset code has been sent.']);
    }

    public function verifyResetOtp(VerifyResetOtpRequest $request): JsonResponse
    {
        if ($this->tooManyOtpAttempts($request, 'verify-reset-otp')) {
            return response()->json(['message' => 'Too many attempts. Please wait.'], 429);
        }

        $record = PasswordResetOtp::where('email', $request->email)
            ->whereNull('used_at')
            ->latest()
            ->first();

        if (! $record || $record->isExpired()) {
            return response()->json(['message' => 'Invalid or expired code.'], 422);
        }

        if (! Hash::check($request->otp, $record->otp)) {
            return response()->json(['message' => 'Invalid reset code.'], 422);
        }

        $resetToken = Str::random(64);
        $record->update([
            'reset_token' => $resetToken,
            'expires_at' => now()->addMinutes(5),
        ]);

        return response()->json(['reset_token' => $resetToken]);
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $record = PasswordResetOtp::where('email', $request->email)
            ->where('reset_token', $request->reset_token)
            ->whereNull('used_at')
            ->first();

        if (! $record || $record->isExpired()) {
            return response()->json(['message' => 'Invalid or expired reset token.'], 422);
        }

        $user = User::where('email', $request->email)->first();

        if (! $user) {
            return response()->json(['message' => 'User not found.'], 422);
        }

        $user->update(['password' => Hash::make($request->password)]);
        $record->update(['used_at' => now()]);

        return response()->json(['message' => 'Password updated successfully.']);
    }

    // ── Two-factor authentication ──────────────────────────────────────────────

    public function verify2fa(Request $request): JsonResponse
    {
        if ($this->tooManyOtpAttempts($request, 'verify-2fa')) {
            return response()->json(['message' => 'Too many attempts. Please wait.'], 429);
        }

        $request->validate([
            'email' => ['required', 'email'],
            'otp' => ['required', 'string', 'digits:6'],
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! $user->two_factor_otp) {
            return response()->json(['message' => 'Invalid or expired code.'], 422);
        }

        if (! $user->two_factor_otp_expires_at || $user->two_factor_otp_expires_at->isPast()) {
            return response()->json(['message' => 'The code has expired.'], 422);
        }

        if (! Hash::check($request->otp, $user->two_factor_otp)) {
            return response()->json(['message' => 'Invalid code.'], 422);
        }

        $user->update([
            'two_factor_otp' => null,
            'two_factor_otp_expires_at' => null,
        ]);

        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->formatUser($user, $request),
        ]);
    }

    public function resend2faOtp(ResendOtpRequest $request): JsonResponse
    {
        if ($this->tooManyResendAttempts($request->email)) {
            return response()->json(['message' => 'Too many resend attempts. Try again later.'], 429);
        }

        $user = User::where('email', $request->email)
            ->where('two_factor_enabled', true)
            ->first();

        if ($user) {
            $otp = $this->generateOtp();
            $user->update([
                'two_factor_otp' => Hash::make($otp),
                'two_factor_otp_expires_at' => now()->addMinutes(10),
            ]);
            $this->sendOtpMail($user->email, $otp, 'two_factor');
        }

        return response()->json(['message' => 'If applicable, a new 2FA code has been sent.']);
    }

    public function toggle2fa(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->update(['two_factor_enabled' => ! $user->two_factor_enabled]);

        return response()->json(['two_factor_enabled' => (bool) $user->two_factor_enabled]);
    }

    // ── Existing endpoints ─────────────────────────────────────────────────────

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $subscription = $user->activeSubscription()->with('plan')->first();

        return response()->json([
            'user' => $this->formatUser($user, $request),
            'subscription' => $subscription
                ? (new SubscriptionResource($subscription))->resolve()
                : null,
        ]);
    }

    // ── Format user ────────────────────────────────────────────────────────────

    private function formatUser(User $user, Request $request): array
    {
        $avatarUrl = null;
        if ($user->avatar) {
            $host = $request->getSchemeAndHttpHost();
            $avatarUrl = $host.'/storage/'.$user->avatar;
        }

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'status' => $user->status,
            'phone' => $user->phone,
            'bio' => $user->bio,
            'avatar_url' => $avatarUrl,
            'signup_method' => $user->signup_method ?? 'email',
            'two_factor_enabled' => (bool) $user->two_factor_enabled,
        ];
    }
}
