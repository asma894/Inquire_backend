<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('authenticated user can access profile page', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get('/profile')->assertStatus(200);
});

test('unauthenticated user cannot access profile page', function () {
    $this->get('/profile')->assertRedirect(route('login'));
});
