<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class EnsureUserRoleExists extends Seeder
{
    public function run(): void
    {
        // Make sure the 'user' role exists for mobile app registrations
        Role::firstOrCreate(
            ['name' => 'user', 'guard_name' => 'web']
        );

        $this->command->info('✓ user role ensured');
    }
}
