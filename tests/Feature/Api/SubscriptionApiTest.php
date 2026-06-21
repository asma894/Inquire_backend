<?php

use App\Models\Plan;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

function trialPlan(): Plan
{
    return Plan::create([
        'name' => 'Simple', 'slug' => 'simple', 'interval' => 'month', 'price' => 9.99,
        'is_trial_eligible' => true, 'is_active' => true, 'sort_order' => 1,
        'features' => ['trial_days' => 14],
    ]);
}

// ── Current subscription ─────────────────────────────────────────────────────

test('current subscription requires authentication', function () {
    $this->getJson('/api/subscriptions/current')->assertUnauthorized();
});

test('current returns null when user has no subscription', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/subscriptions/current')
        ->assertOk()
        ->assertJson(['subscription' => null]);
});

// ── Start trial ──────────────────────────────────────────────────────────────

test('start trial requires a plan_id', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/subscriptions/trial', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors('plan_id');
});

test('user can start a free trial on an eligible plan', function () {
    $plan = trialPlan();
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->postJson('/api/subscriptions/trial', ['plan_id' => $plan->id])
        ->assertCreated()
        ->assertJsonStructure(['subscription']);

    $this->assertDatabaseHas('subscriptions', [
        'user_id' => $user->id,
        'plan_id' => $plan->id,
        'type' => 'trial',
        'status' => 'trialing',
    ]);
});

test('user cannot start a second trial', function () {
    $plan = trialPlan();
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->postJson('/api/subscriptions/trial', ['plan_id' => $plan->id])->assertCreated();

    // Second attempt is blocked (already has active subscription / used trial)
    $this->postJson('/api/subscriptions/trial', ['plan_id' => $plan->id])
        ->assertStatus(409);
});

// ── Current reflects an active trial ─────────────────────────────────────────

test('current returns the active trial after starting one', function () {
    $plan = trialPlan();
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->postJson('/api/subscriptions/trial', ['plan_id' => $plan->id])->assertCreated();

    $this->getJson('/api/subscriptions/current')
        ->assertOk()
        ->assertJsonPath('subscription.status', 'trialing');
});
