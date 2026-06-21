<?php

use App\Models\Plan;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('plans endpoint requires authentication', function () {
    $this->getJson('/api/plans')->assertUnauthorized();
});

test('authenticated user can list active plans', function () {
    $user = User::factory()->create(['status' => 'active']);

    Plan::create([
        'name' => 'Pro Monthly',
        'slug' => 'pro-monthly-test',
        'interval' => 'month',
        'price' => 19.99,
        'is_trial_eligible' => true,
        'is_active' => true,
        'sort_order' => 1,
        'features' => ['trial_days' => 14],
    ]);

    Plan::create([
        'name' => 'Legacy',
        'slug' => 'legacy-inactive-test',
        'interval' => 'month',
        'price' => 9.99,
        'is_trial_eligible' => false,
        'is_active' => false,
        'sort_order' => 2,
        'features' => [],
    ]);

    Sanctum::actingAs($user);

    $this->getJson('/api/plans')
        ->assertOk()
        ->assertJsonStructure([
            'data' => [
                '*' => ['id', 'name', 'slug', 'interval', 'price', 'is_trial_eligible', 'trial_days', 'features'],
            ],
        ])
        ->assertJsonPath('data.0.slug', 'pro-monthly-test')
        ->assertJsonPath('data.0.is_trial_eligible', true)
        ->assertJsonCount(1, 'data');
});
