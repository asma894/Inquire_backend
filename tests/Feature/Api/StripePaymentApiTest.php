<?php

use App\Models\Plan;
use App\Models\User;
use App\Services\StripePaymentService;
use Laravel\Sanctum\Sanctum;

// Stripe is mocked everywhere — no real Stripe API calls happen in CI.

function activePaidPlan(): Plan
{
    return Plan::create([
        'name' => 'Pro', 'slug' => 'pro', 'interval' => 'month', 'price' => 19.99,
        'is_trial_eligible' => true, 'is_active' => true, 'sort_order' => 1, 'features' => [],
    ]);
}

function freePlan(): Plan
{
    return Plan::create([
        'name' => 'Free', 'slug' => 'free-plan', 'interval' => 'month', 'price' => 0,
        'is_trial_eligible' => true, 'is_active' => true, 'sort_order' => 2, 'features' => [],
    ]);
}

// ── Stripe config ──────────────────────────────────────────────────────────────

test('stripe config returns 503 when stripe is not configured', function () {
    $this->mock(StripePaymentService::class, fn ($m) => $m->shouldReceive('isConfigured')->andReturn(false));

    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/payments/stripe/config')
        ->assertStatus(503)
        ->assertJson(['enabled' => false]);
});

test('stripe config returns public config when configured', function () {
    $this->mock(StripePaymentService::class, function ($m) {
        $m->shouldReceive('isConfigured')->andReturn(true);
        $m->shouldReceive('publicConfig')->andReturn([
            'publishable_key' => 'pk_test_123',
            'enabled' => true,
        ]);
    });

    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/payments/stripe/config')
        ->assertOk()
        ->assertJson(['publishable_key' => 'pk_test_123', 'enabled' => true]);
});

// ── Payment intent ───────────────────────────────────────────────────────────

test('payment intent requires authentication', function () {
    $this->postJson('/api/payments/stripe/intent')->assertUnauthorized();
});

test('payment intent returns 503 when stripe is not configured', function () {
    $this->mock(StripePaymentService::class, fn ($m) => $m->shouldReceive('isConfigured')->andReturn(false));

    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/payments/stripe/intent', ['plan_id' => 'pro'])
        ->assertStatus(503);
});

test('payment intent rejects an unknown plan with 422', function () {
    $this->mock(StripePaymentService::class, fn ($m) => $m->shouldReceive('isConfigured')->andReturn(true));

    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/payments/stripe/intent', ['plan_id' => 'does-not-exist'])
        ->assertStatus(422)
        ->assertJsonFragment(['message' => 'Plan not found.']);
});

test('payment intent rejects a free plan with 422', function () {
    $this->mock(StripePaymentService::class, fn ($m) => $m->shouldReceive('isConfigured')->andReturn(true));
    $plan = freePlan();

    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/payments/stripe/intent', ['plan_id' => $plan->id])
        ->assertStatus(422)
        ->assertJsonFragment(['message' => 'This plan is free and does not require payment.']);
});

test('payment intent creates an intent for a paid plan (mocked stripe)', function () {
    $plan = activePaidPlan();
    $user = User::factory()->create();

    $this->mock(StripePaymentService::class, function ($m) {
        $m->shouldReceive('isConfigured')->andReturn(true);
        $m->shouldReceive('createPaymentIntent')->andReturn([
            'client_secret' => 'pi_test_secret_123',
            'payment_intent_id' => 'pi_test_123',
        ]);
    });

    Sanctum::actingAs($user);

    $this->postJson('/api/payments/stripe/intent', ['plan_id' => $plan->id])
        ->assertCreated()
        ->assertJsonStructure(['message', 'plan', 'client_secret', 'payment_intent_id']);
});

// ── Confirm validation ───────────────────────────────────────────────────────

test('payment confirm requires a valid stripe intent id format', function () {
    $this->mock(StripePaymentService::class, fn ($m) => $m->shouldReceive('isConfigured')->andReturn(true));
    $plan = activePaidPlan();

    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/payments/stripe/confirm', [
        'plan_id' => $plan->id,
        'payment_intent_id' => 'not-a-pi-id',
    ])->assertStatus(422)->assertJsonValidationErrors('payment_intent_id');
});
