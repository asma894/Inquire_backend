<?php

use App\Models\User;

// Unit tests — no database needed, use new User() directly

// ── Name accessors ────────────────────────────────────────────────────────────

test('first_name returns first word of name', function () {
    $user = new User(['name' => 'John Doe']);
    expect($user->first_name)->toBe('John');
});

test('last_name returns second word of name', function () {
    $user = new User(['name' => 'John Doe']);
    expect($user->last_name)->toBe('Doe');
});

test('first_name works with single name', function () {
    $user = new User(['name' => 'Madonna']);
    expect($user->first_name)->toBe('Madonna');
});

test('last_name is empty string for single name', function () {
    $user = new User(['name' => 'Madonna']);
    expect($user->last_name)->toBe('');
});

// ── Avatar ────────────────────────────────────────────────────────────────────

test('avatar_url returns svg data uri when no avatar uploaded', function () {
    $user = new User(['name' => 'John Doe', 'avatar' => null]);
    expect($user->avatar_url)->toStartWith('data:image/svg+xml;base64,');
});

test('avatar initials use first letters of first and last name', function () {
    $user = new User(['name' => 'John Doe', 'avatar' => null]);
    $decoded = base64_decode(str_replace('data:image/svg+xml;base64,', '', $user->avatar_url));
    expect($decoded)->toContain('JD');
});

// ── Role helpers ──────────────────────────────────────────────────────────────

test('isSuperAdmin returns true for superadmin role', function () {
    $user = new User(['role' => 'superadmin']);
    expect($user->isSuperAdmin())->toBeTrue();
});

test('isSuperAdmin returns false for regular user', function () {
    $user = new User(['role' => 'user']);
    expect($user->isSuperAdmin())->toBeFalse();
});

// ── Status helpers ────────────────────────────────────────────────────────────

test('isActive returns true when status is active', function () {
    $user = new User(['status' => 'active']);
    expect($user->isActive())->toBeTrue();
});

test('isActive returns false when status is inactive', function () {
    $user = new User(['status' => 'inactive']);
    expect($user->isActive())->toBeFalse();
});
