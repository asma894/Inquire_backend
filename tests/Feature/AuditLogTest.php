<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function makeAuditSuperAdmin(): User
{
    $user = User::factory()->superadmin()->create();
    $role = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
    $user->assignRole($role);

    return $user;
}

// ── Monitoring: audit logs access control ────────────────────────────────────

test('guest cannot view audit logs', function () {
    $this->get('/audit-logs')->assertRedirect(route('login'));
});

test('regular user without consult_logs permission gets 403', function () {
    $this->actingAs(User::factory()->create())
        ->get('/audit-logs')
        ->assertForbidden();
});

test('super admin can view the audit logs page', function () {
    $this->actingAs(makeAuditSuperAdmin())
        ->get('/audit-logs')
        ->assertOk();
});
