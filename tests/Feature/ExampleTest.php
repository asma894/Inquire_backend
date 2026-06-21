<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('homepage redirects guests to login', function () {
    $this->get('/')->assertRedirect(route('login'));
});

test('authenticated user can access homepage', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get('/')->assertStatus(200);
});
