<?php

use App\Models\User;
use Laravel\Sanctum\Sanctum;

// ── Public auth endpoints (mobile API) ────────────────────────────────────────

test('check-email returns exists false for unknown email', function () {
    $this->postJson('/api/auth/check-email', [
        'email' => 'unknown@example.com',
    ])
        ->assertOk()
        ->assertJson([
            'exists' => false,
            'has_2fa' => false,
        ]);
});

test('check-email returns exists true for registered user', function () {
    $user = User::factory()->create(['two_factor_enabled' => true]);

    $this->postJson('/api/auth/check-email', [
        'email' => $user->email,
    ])
        ->assertOk()
        ->assertJson([
            'exists' => true,
            'has_2fa' => true,
        ]);
});

test('api login returns bearer token for valid credentials', function () {
    $user = User::factory()->create([
        'password' => 'password',
        'status' => 'active',
        'email_verified_at' => now(),
    ]);

    $this->postJson('/api/auth/login', [
        'email' => $user->email,
        'password' => 'password',
    ])
        ->assertOk()
        ->assertJsonStructure([
            'access_token',
            'token_type',
            'user' => ['id', 'email', 'role', 'status'],
        ])
        ->assertJsonPath('token_type', 'Bearer');
});

test('api login rejects invalid credentials with 422', function () {
    $user = User::factory()->create();

    $this->postJson('/api/auth/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ])->assertStatus(422);
});

test('protected api routes return 401 without token', function () {
    $this->getJson('/api/auth/me')->assertUnauthorized();
});

test('authenticated user can fetch profile via api me', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->getJson('/api/auth/me')
        ->assertOk()
        ->assertJsonPath('user.email', $user->email);
});

test('authenticated user can logout and sanctum token is deleted', function () {
    $user = User::factory()->create();
    $token = $user->createToken('mobile')->plainTextToken;

    expect($user->tokens()->count())->toBe(1);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/auth/logout')
        ->assertOk()
        ->assertJson(['message' => 'Logged out.']);

    expect($user->fresh()->tokens()->count())->toBe(0);
});

test('api register requires email verification flow', function () {
    $this->postJson('/api/auth/register', [
        'name' => 'Mobile User',
        'email' => 'mobile@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])
        ->assertCreated()
        ->assertJson([
            'requires_email_verification' => true,
            'email' => 'mobile@example.com',
        ]);

    $this->assertDatabaseHas('users', [
        'email' => 'mobile@example.com',
        'status' => 'inactive',
    ]);
});
