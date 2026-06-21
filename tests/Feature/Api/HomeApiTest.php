<?php

use App\Models\Dataset;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('home stats requires authentication', function () {
    $this->getJson('/api/home/stats')->assertUnauthorized();
});

test('authenticated user receives home stats', function () {
    $user = User::factory()->create(['status' => 'active']);

    Dataset::create([
        'user_id' => $user->id,
        'name' => 'Sales Q1',
        'type' => 'excel',
        'records' => 120,
        'status' => 'active',
    ]);

    Sanctum::actingAs($user);

    $this->getJson('/api/home/stats')
        ->assertOk()
        ->assertJson([
            'datasets' => 1,
            'queries' => 0,
            'records' => 120,
        ]);
});

test('home datasets requires authentication', function () {
    $this->getJson('/api/home/datasets')->assertUnauthorized();
});

test('authenticated user can list recent datasets', function () {
    $user = User::factory()->create(['status' => 'active']);

    Sanctum::actingAs($user);

    $this->getJson('/api/home/datasets')
        ->assertOk()
        ->assertJsonStructure(['data'])
        ->assertJsonPath('data', []);
});
