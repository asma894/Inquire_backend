<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ── Sign in page ──────────────────────────────────────────────────────────────

test('signin page renders successfully', function () {
    $this->get('/signin')->assertStatus(200);
});

test('authenticated user is redirected away from signin page', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get('/signin')->assertRedirect();
});

// ── Successful login ──────────────────────────────────────────────────────────

test('active user can sign in', function () {
    $user = User::factory()->create(['status' => 'active']);

    $this->post('/signin', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticated();
});

// ── Failed login ──────────────────────────────────────────────────────────────

test('user cannot sign in with wrong password', function () {
    $user = User::factory()->create();

    $this->post('/signin', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('user cannot sign in with non-existent email', function () {
    $this->post('/signin', [
        'email' => 'ghost@example.com',
        'password' => 'password',
    ]);

    $this->assertGuest();
});

test('inactive user is rejected after login', function () {
    $user = User::factory()->inactive()->create();

    $this->post('/signin', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('login'));

    $this->assertGuest();
});

// ── Logout ────────────────────────────────────────────────────────────────────

test('authenticated user can logout', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/logout')
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

// ── Route protection ──────────────────────────────────────────────────────────

test('guest is redirected to login from dashboard', function () {
    $this->get('/')->assertRedirect(route('login'));
});

test('guest is redirected to login from users page', function () {
    $this->get('/users')->assertRedirect(route('login'));
});

test('guest is redirected to login from roles page', function () {
    $this->get('/roles')->assertRedirect(route('login'));
});

test('active user can access dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get('/')->assertStatus(200);
});

test('active user can access profile', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get('/profile')->assertStatus(200);
});
