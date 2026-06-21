<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function adminUser(): User
{
    $user = User::factory()->superadmin()->create();
    $role = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
    $user->assignRole($role);

    return $user;
}

// ── Access control ────────────────────────────────────────────────────────────

test('guest cannot access roles list', function () {
    $this->get('/roles')->assertRedirect(route('login'));
});

test('regular user without permission gets 403 on roles list', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get('/roles')->assertStatus(403);
});

test('superadmin can access roles list', function () {
    $this->actingAs(adminUser())->get('/roles')->assertStatus(200);
});

test('superadmin can access create role page', function () {
    $this->actingAs(adminUser())->get('/roles/create')->assertStatus(200);
});

// ── Create role ───────────────────────────────────────────────────────────────

test('superadmin can create a role', function () {
    $this->actingAs(adminUser())
        ->post('/roles', ['name' => 'editor'])
        ->assertRedirect(route('roles.index'));

    $this->assertDatabaseHas('roles', ['name' => 'editor']);
});

test('role name is stored in lowercase', function () {
    $this->actingAs(adminUser())
        ->post('/roles', ['name' => 'ContentManager']);

    $this->assertDatabaseHas('roles', ['name' => 'contentmanager']);
});

test('cannot create role with duplicate name', function () {
    Role::firstOrCreate(['name' => 'manager', 'guard_name' => 'web']);

    $this->actingAs(adminUser())
        ->post('/roles', ['name' => 'manager'])
        ->assertSessionHasErrors('name');
});

test('cannot create role with empty name', function () {
    $this->actingAs(adminUser())
        ->post('/roles', ['name' => ''])
        ->assertSessionHasErrors('name');
});

// ── Permissions ───────────────────────────────────────────────────────────────

test('superadmin can view role permissions page', function () {
    $role = Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'web']);

    $this->actingAs(adminUser())
        ->get(route('roles.permissions', $role))
        ->assertStatus(200);
});

test('superadmin can assign permissions to a role', function () {
    $admin = adminUser();
    $role = Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'consult_user_list', 'guard_name' => 'web']);

    $this->actingAs($admin)
        ->patch(route('roles.permissions.update', $role), [
            'permissions' => ['consult_user_list'],
        ])->assertRedirect(route('roles.index'));

    expect($role->fresh()->hasPermissionTo('consult_user_list'))->toBeTrue();
});

test('cannot modify superadmin role permissions', function () {
    $role = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);

    $this->actingAs(adminUser())
        ->patch(route('roles.permissions.update', $role), [
            'permissions' => [],
        ])->assertStatus(403);
});

// ── Delete role ───────────────────────────────────────────────────────────────

test('superadmin can delete an empty role', function () {
    $role = Role::firstOrCreate(['name' => 'temporary', 'guard_name' => 'web']);

    $this->actingAs(adminUser())
        ->delete(route('roles.destroy', $role))
        ->assertRedirect();

    $this->assertDatabaseMissing('roles', ['name' => 'temporary']);
});

test('cannot delete role with assigned users', function () {
    $role = Role::firstOrCreate(['name' => 'occupied', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->assignRole($role);

    $this->actingAs(adminUser())
        ->delete(route('roles.destroy', $role))
        ->assertRedirect()
        ->assertSessionHas('error');

    $this->assertDatabaseHas('roles', ['name' => 'occupied']);
});

test('cannot delete superadmin role', function () {
    $role = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);

    $this->actingAs(adminUser())
        ->delete(route('roles.destroy', $role))
        ->assertStatus(403);
});
