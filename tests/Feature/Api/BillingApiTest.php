<?php

use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('billing summary requires authentication', function () {
    $this->getJson('/api/billing/summary')->assertUnauthorized();
});

test('authenticated user receives billing summary structure', function () {
    $user = User::factory()->create(['status' => 'active']);

    Sanctum::actingAs($user);

    $this->getJson('/api/billing/summary')
        ->assertOk()
        ->assertJsonStructure([
            'subscription',
            'latest_invoice',
            'invoice_count',
        ])
        ->assertJsonPath('invoice_count', 0);
});

test('billing invoices requires authentication', function () {
    $this->getJson('/api/billing/invoices')->assertUnauthorized();
});

test('authenticated user can list invoices', function () {
    $user = User::factory()->create(['status' => 'active']);

    Sanctum::actingAs($user);

    $this->getJson('/api/billing/invoices')
        ->assertOk()
        ->assertJsonStructure(['data'])
        ->assertJsonPath('data', []);
});
