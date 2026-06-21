<?php

use App\Models\DatasetProvider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function makeProviderSuperAdmin(): User
{
    $user = User::factory()->superadmin()->create();
    $role = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
    $user->assignRole($role);

    return $user;
}

// ── Access control (B2 — super admin only) ───────────────────────────────────

test('guest cannot access providers list', function () {
    $this->get('/providers')->assertRedirect(route('login'));
});

test('regular user cannot create a provider', function () {
    $this->actingAs(User::factory()->create())
        ->post('/providers', ['name' => 'X', 'type' => 'csv'])
        ->assertForbidden();
});

// ── Create (B1/B2) ───────────────────────────────────────────────────────────

test('super admin can create a dataset provider', function () {
    $admin = makeProviderSuperAdmin();

    $this->actingAs($admin)
        ->post('/providers', [
            'name' => 'Company Sheets',
            'type' => 'google_sheets',
            'is_enabled' => true,
        ])
        ->assertRedirect(route('providers.index'));

    $this->assertDatabaseHas('dataset_providers', [
        'name' => 'Company Sheets',
        'type' => 'google_sheets',
        'created_by' => $admin->id,
    ]);
});

test('provider creation rejects an invalid type', function () {
    $admin = makeProviderSuperAdmin();

    $this->actingAs($admin)
        ->post('/providers', ['name' => 'Bad', 'type' => 'not_a_real_type'])
        ->assertSessionHasErrors('type');
});

// ── Update / delete / toggle (B2) ────────────────────────────────────────────

test('super admin can update their own provider', function () {
    $admin = makeProviderSuperAdmin();
    $provider = DatasetProvider::create([
        'name' => 'Old Name', 'type' => 'csv', 'slug' => 'old', 'is_enabled' => true, 'created_by' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->put("/providers/{$provider->id}", ['name' => 'New Name', 'is_enabled' => true])
        ->assertRedirect(route('providers.index'));

    expect($provider->fresh()->name)->toBe('New Name');
});

test('super admin can delete their own provider', function () {
    $admin = makeProviderSuperAdmin();
    $provider = DatasetProvider::create([
        'name' => 'Temp', 'type' => 'csv', 'slug' => 'temp', 'is_enabled' => true, 'created_by' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->delete("/providers/{$provider->id}")
        ->assertRedirect(route('providers.index'));

    $this->assertDatabaseMissing('dataset_providers', ['id' => $provider->id]);
});

test('toggle-enabled flips the is_enabled flag', function () {
    $admin = makeProviderSuperAdmin();
    $provider = DatasetProvider::create([
        'name' => 'Toggle Me', 'type' => 'csv', 'slug' => 'toggle', 'is_enabled' => true, 'created_by' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->patch("/providers/{$provider->id}/toggle-enabled")
        ->assertOk()
        ->assertJson(['success' => true, 'is_enabled' => false]);

    expect($provider->fresh()->is_enabled)->toBeFalse();
});

test('super admin cannot delete a provider created by someone else', function () {
    $owner = makeProviderSuperAdmin();
    $otherAdmin = makeProviderSuperAdmin();
    $provider = DatasetProvider::create([
        'name' => 'Not Yours', 'type' => 'csv', 'slug' => 'notyours', 'is_enabled' => true, 'created_by' => $owner->id,
    ]);

    $this->actingAs($otherAdmin)
        ->delete("/providers/{$provider->id}")
        ->assertForbidden();

    $this->assertDatabaseHas('dataset_providers', ['id' => $provider->id]);
});
