<?php

use App\Models\PasswordResetOtp;

// Boot the Laravel app so Eloquent datetime casts resolve.
uses(Tests\TestCase::class, Illuminate\Foundation\Testing\RefreshDatabase::class);

// Unit tests — model logic only, attributes set in-memory (no persistence).

test('isExpired returns true when expires_at is in the past', function () {
    $otp = new PasswordResetOtp(['expires_at' => now()->subMinute()]);
    expect($otp->isExpired())->toBeTrue();
});

test('isExpired returns false when expires_at is in the future', function () {
    $otp = new PasswordResetOtp(['expires_at' => now()->addMinutes(10)]);
    expect($otp->isExpired())->toBeFalse();
});

test('isUsed returns true when used_at is set', function () {
    $otp = new PasswordResetOtp(['used_at' => now()]);
    expect($otp->isUsed())->toBeTrue();
});

test('isUsed returns false when used_at is null', function () {
    $otp = new PasswordResetOtp(['used_at' => null]);
    expect($otp->isUsed())->toBeFalse();
});
