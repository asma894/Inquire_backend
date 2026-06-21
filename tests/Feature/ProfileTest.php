<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('profile page is displayed', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get('/profile')->assertStatus(200);
});

test('guest cannot access profile page', function () {
    $this->get('/profile')->assertRedirect(route('login'));
});

// ProfileController validates 'fname' and 'lname' — not 'first_name'/'last_name'
test('user can update their profile', function () {
    $user = User::factory()->create(['name' => 'Old Name']);

    $this->actingAs($user)->post('/profile', [
        'fname' => 'New',
        'lname' => 'Name',
        'email' => $user->email,
    ])->assertRedirect(route('profile'));

    expect($user->fresh()->name)->toBe('New Name');
});
