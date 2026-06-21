<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

function makeSuperAdmin(): User
{
    $user = User::factory()->superadmin()->create();
    $role = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
    $user->assignRole($role);

    return $user;
}

function makeRegularUser(): User
{
    return User::factory()->create();
}

function makeRoleWithPermission(string $roleName, array $permissions = []): Role
{
    $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
    foreach ($permissions as $perm) {
        $p = Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        $role->givePermissionTo($p);
    }

    return $role;
}

// ── Access control ────────────────────────────────────────────────────────────

test('guest cannot access user list', function () {
    $this->get('/users')->assertRedirect(route('login'));
});

test('regular user without permission gets 403 on user list', function () {
    $this->actingAs(makeRegularUser())->get('/users')->assertStatus(403);
});

test('superadmin can access user list', function () {
    $this->actingAs(makeSuperAdmin())->get('/users')->assertStatus(200);
});

test('user with consult_user_list permission can access user list', function () {
    $role = makeRoleWithPermission('manager', ['consult_user_list']);
    $user = User::factory()->create();
    $user->assignRole($role);

    $this->actingAs($user)->get('/users')->assertStatus(200);
});

// ── Create user ───────────────────────────────────────────────────────────────

test('superadmin can access create user page', function () {
    $this->actingAs(makeSuperAdmin())->get('/users/create')->assertStatus(200);
});

test('regular user without permission gets 403 on create user page', function () {
    $this->actingAs(makeRegularUser())->get('/users/create')->assertStatus(403);
});

test('superadmin can create a new user', function () {
    $admin = makeSuperAdmin();
    Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'web']);

    $this->actingAs($admin)->post('/users', [
        'fname' => 'Sarah',
        'lname' => 'Connor',
        'email' => 'sarah@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'editor',
    ])->assertRedirect(route('users.index'));

    $this->assertDatabaseHas('users', ['email' => 'sarah@example.com']);
});

test('new user is automatically active and approved', function () {
    $admin = makeSuperAdmin();
    Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'web']);

    $this->actingAs($admin)->post('/users', [
        'fname' => 'Auto',
        'lname' => 'Approved',
        'email' => 'auto@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'editor',
    ]);

    $user = User::where('email', 'auto@example.com')->first();
    expect($user->status)->toBe('active');
});

test('cannot create user with duplicate email', function () {
    User::factory()->create(['email' => 'taken@example.com']);
    Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'web']);

    $this->actingAs(makeSuperAdmin())->post('/users', [
        'fname' => 'Dupe',
        'lname' => 'User',
        'email' => 'taken@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'editor',
    ])->assertSessionHasErrors('email');
});

test('cannot create user without role', function () {
    $this->actingAs(makeSuperAdmin())->post('/users', [
        'fname' => 'No',
        'lname' => 'Role',
        'email' => 'norole@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => '',
    ])->assertSessionHasErrors('role');
});

test('admin create user ignores submitted password and auto-generates credentials', function () {
    Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'web']);

    $this->actingAs(makeSuperAdmin())->post('/users', [
        'fname' => 'Short',
        'lname' => 'Pass',
        'email' => 'short@example.com',
        'password' => '123',
        'password_confirmation' => '123',
        'role' => 'editor',
    ])->assertRedirect(route('users.index'));

    $user = User::where('email', 'short@example.com')->first();
    expect($user)->not->toBeNull();
    expect(\Illuminate\Support\Facades\Hash::check('123', $user->password))->toBeFalse();
});

// ── Toggle status ─────────────────────────────────────────────────────────────

test('superadmin can deactivate an active user', function () {
    $admin = makeSuperAdmin();
    $user = User::factory()->create(['status' => 'active']);

    $this->actingAs($admin)
        ->patch(route('users.toggle-status', $user));

    expect($user->fresh()->status)->toBe('inactive');
});

test('superadmin can activate an inactive user', function () {
    $admin = makeSuperAdmin();
    $user = User::factory()->inactive()->create();

    $this->actingAs($admin)
        ->patch(route('users.toggle-status', $user));

    expect($user->fresh()->status)->toBe('active');
});

test('regular user cannot toggle status', function () {
    $regular = makeRegularUser();
    $target = User::factory()->create();

    $this->actingAs($regular)
        ->patch(route('users.toggle-status', $target))
        ->assertStatus(403);
});

// ── Edit user ─────────────────────────────────────────────────────────────────

test('superadmin can update a user role', function () {
    $admin = makeSuperAdmin();
    $user = User::factory()->create(['name' => 'Old Name', 'role' => 'user']);
    Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'web']);

    $this->actingAs($admin)->patch(route('users.update', $user), [
        'role' => 'editor',
    ])->assertRedirect(route('users.index'));

    expect($user->fresh()->role)->toBe('editor');
});

// ── Delete user ───────────────────────────────────────────────────────────────

test('superadmin can delete a user', function () {
    $admin = makeSuperAdmin();
    $user = User::factory()->create();

    $this->actingAs($admin)
        ->delete(route('users.destroy', $user))
        ->assertRedirect(route('users.index'));

    $this->assertDatabaseMissing('users', ['id' => $user->id]);
});

test('regular user cannot delete users', function () {
    $regular = makeRegularUser();
    $target = User::factory()->create();

    $this->actingAs($regular)
        ->delete(route('users.destroy', $target))
        ->assertStatus(403);

    $this->assertDatabaseHas('users', ['id' => $target->id]);
});
