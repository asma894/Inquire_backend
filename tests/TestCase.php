<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Seed all permissions used in the app
        $permissions = [
            'update_profile',
            'consult_user_list',
            'create_user',
            'edit_user',
            'delete_user',
            'activate_user',
            'deactivate_user',
            'consult_roles_list',
            'create_role',
            'edit_role',
            'delete_role',
            'consult_logs',
            'dataset.upload',
            'ai.config.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // Create superadmin role with all permissions
        $superadminRole = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
        $superadminRole->syncPermissions($permissions);
    }
}
