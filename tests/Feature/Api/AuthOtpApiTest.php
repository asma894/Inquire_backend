<?php

use App\Models\PasswordResetOtp;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;

// ── Forgot password ──────────────────────────────────────────────────────────

test('forgot-password returns 200 for known email', function () {
    Mail::fake();
    $user = User::factory()->create(['email_verified_at' => now()]);

    $this->postJson('/api/auth/forgot-password', ['email' => $user->email])
        ->assertOk()
        ->assertJsonFragment(['message' => 'If that email exists, a reset code has been sent.']);
});

test('forgot-password returns same 200 for unknown email (no enumeration)', function () {
    $this->postJson('/api/auth/forgot-password', ['email' => 'nobody@example.com'])
        ->assertOk()
        ->assertJsonFragment(['message' => 'If that email exists, a reset code has been sent.']);
});

// ── Verify reset OTP + reset password ───────────────────────────────────────

test('verify-reset-otp returns reset_token for valid otp', function () {
    $user = User::factory()->create();
    $otp = '123456';

    PasswordResetOtp::create([
        'email' => $user->email,
        'otp' => Hash::make($otp),
        'expires_at' => now()->addMinutes(10),
    ]);

    $this->postJson('/api/auth/verify-reset-otp', [
        'email' => $user->email,
        'otp' => $otp,
    ])
        ->assertOk()
        ->assertJsonStructure(['reset_token']);
});

test('verify-reset-otp rejects expired otp with 422', function () {
    $user = User::factory()->create();
    $otp = '654321';

    PasswordResetOtp::create([
        'email' => $user->email,
        'otp' => Hash::make($otp),
        'expires_at' => now()->subMinute(),
    ]);

    $this->postJson('/api/auth/verify-reset-otp', [
        'email' => $user->email,
        'otp' => $otp,
    ])->assertStatus(422);
});

test('reset-password updates password when reset_token is valid', function () {
    $user = User::factory()->create();
    $token = \Illuminate\Support\Str::random(64);

    PasswordResetOtp::create([
        'email' => $user->email,
        'otp' => Hash::make('000000'),
        'reset_token' => $token,
        'expires_at' => now()->addMinutes(5),
    ]);

    $this->postJson('/api/auth/reset-password', [
        'email' => $user->email,
        'reset_token' => $token,
        'password' => 'NewPass123!',
        'password_confirmation' => 'NewPass123!',
    ])
        ->assertOk()
        ->assertJsonFragment(['message' => 'Password updated successfully.']);
});

// ── Email verification ────────────────────────────────────────────────────────

test('verify-email marks user as verified for valid otp', function () {
    $otp = '445566';
    $user = User::factory()->create([
        'email_verified_at' => null,
        'email_otp' => Hash::make($otp),
        'email_otp_expires_at' => now()->addMinutes(10),
        'status' => 'inactive',
    ]);

    $this->postJson('/api/auth/verify-email', [
        'email' => $user->email,
        'otp' => $otp,
    ])
        ->assertOk()
        ->assertJsonStructure(['access_token']);

    expect($user->fresh()->email_verified_at)->not->toBeNull();
});

// ── 2FA ──────────────────────────────────────────────────────────────────────

test('verify-2fa returns token for valid otp', function () {
    $otp = '246810';
    $user = User::factory()->create([
        'two_factor_enabled' => true,
        'two_factor_otp' => Hash::make($otp),
        'two_factor_otp_expires_at' => now()->addMinutes(10),
        'email_verified_at' => now(),
        'status' => 'active',
    ]);

    $this->postJson('/api/auth/verify-2fa', [
        'email' => $user->email,
        'otp' => $otp,
    ])
        ->assertOk()
        ->assertJsonStructure(['access_token', 'token_type']);
});

test('toggle-2fa requires authentication', function () {
    $this->postJson('/api/auth/toggle-2fa')->assertUnauthorized();
});

test('toggle-2fa enables 2fa for user that had it off', function () {
    $user = User::factory()->create(['two_factor_enabled' => false]);
    Sanctum::actingAs($user);

    $this->postJson('/api/auth/toggle-2fa')
        ->assertOk()
        ->assertJson(['two_factor_enabled' => true]);

    expect($user->fresh()->two_factor_enabled)->toBeTrue();
});
