<?php

use App\Models\AiConfig;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function makeAiSuperAdmin(): User
{
    $user = User::factory()->superadmin()->create();
    $role = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
    $user->assignRole($role);

    return $user;
}

// ── Access control (B3/B4 — super admin only) ────────────────────────────────

test('guest cannot open ai config', function () {
    $this->get('/ai-config')->assertRedirect(route('login'));
});

test('regular user cannot update ai config', function () {
    $this->actingAs(User::factory()->create())
        ->patch('/ai-config', ['temperature' => 0.7, 'max_tokens' => 1000])
        ->assertForbidden();
});

// ── Token limit & temperature (B7) ───────────────────────────────────────────

test('super admin can update temperature and max tokens', function () {
    $admin = makeAiSuperAdmin();

    $this->actingAs($admin)
        ->patch('/ai-config', [
            'temperature' => 1.2,
            'max_tokens' => 4000,
            'system_prompt' => 'Be concise.',
        ])
        ->assertRedirect();

    $config = AiConfig::forUser($admin->id);
    expect((float) $config->temperature)->toBe(1.2)
        ->and((int) $config->max_tokens)->toBe(4000);
});

test('ai config rejects out-of-range temperature', function () {
    $admin = makeAiSuperAdmin();

    $this->actingAs($admin)
        ->patch('/ai-config', ['temperature' => 5, 'max_tokens' => 1000])
        ->assertSessionHasErrors('temperature');
});

test('ai config rejects max tokens above the allowed ceiling', function () {
    $admin = makeAiSuperAdmin();

    $this->actingAs($admin)
        ->patch('/ai-config', ['temperature' => 0.7, 'max_tokens' => 999999])
        ->assertSessionHasErrors('max_tokens');
});

// ── Active provider selection (B3) ───────────────────────────────────────────

test('super admin can activate a known provider', function () {
    $admin = makeAiSuperAdmin();
    // A provider must have an API key before it can be activated.
    AiConfig::forUser($admin->id)->updateProvider('openai', ['api_key' => 'sk-test-123']);

    $this->actingAs($admin)
        ->post('/ai-config/providers/openai/activate')
        ->assertOk()
        ->assertJson(['success' => true, 'active' => 'openai']);
});

test('activating an unknown provider returns 422', function () {
    $admin = makeAiSuperAdmin();

    $this->actingAs($admin)
        ->post('/ai-config/providers/not-a-provider/activate')
        ->assertStatus(422)
        ->assertJson(['success' => false]);
});

// ── API key / model update (B4) ──────────────────────────────────────────────

test('super admin can update a provider api key and model', function () {
    $admin = makeAiSuperAdmin();

    $this->actingAs($admin)
        ->post('/ai-config/providers/openai/update', [
            'api_key' => 'sk-test-12345',
            'model' => 'gpt-4o',
            'enabled' => true,
        ])
        ->assertOk()
        ->assertJson(['success' => true]);
});

// ── Fallback provider (B5) ───────────────────────────────────────────────────

test('super admin can set a fallback provider', function () {
    $admin = makeAiSuperAdmin();
    $config = AiConfig::forUser($admin->id);
    $config->updateProvider('openai', ['api_key' => 'sk-test-123']);
    $config->setActiveProvider('openai');

    $this->actingAs($admin)
        ->post('/ai-config/fallback', ['provider' => 'claude'])
        ->assertOk()
        ->assertJson(['success' => true, 'fallback' => 'claude']);
});

test('fallback cannot equal the active provider', function () {
    $admin = makeAiSuperAdmin();
    $config = AiConfig::forUser($admin->id);
    $config->updateProvider('openai', ['api_key' => 'sk-test-123']);
    $config->setActiveProvider('openai');

    $this->actingAs($admin)
        ->post('/ai-config/fallback', ['provider' => 'openai'])
        ->assertStatus(422)
        ->assertJson(['success' => false]);
});
