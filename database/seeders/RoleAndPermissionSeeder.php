<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 2. Delete any leftover permissions or roles from old test runs that aren't using the 'web' guard
        Permission::where('guard_name', '<>', 'web')->delete();
        Role::where('guard_name', '<>', 'web')->delete();

        $permissions = [
            'view customers',
            'promote users',
            'delete users',
            'manage orders',
            'refund orders',
            'manage products',
            'manage articles',
            'manage faqs',
            'upload system assets',
        ];

        // 3. Explicitly assign the 'web' guard to prevent multi-guard Sanctum mismatches
        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission, 
                'guard_name' => 'web'
            ]);
        }

        // 4. Create core roles under the 'web' guard
        $adminRole = Role::firstOrCreate([
            'name' => 'admin', 
            'guard_name' => 'web'
        ]);
        
        Role::firstOrCreate([
            'name' => 'customer', 
            'guard_name' => 'web'
        ]);

        // 5. Grant all permissions to the admin role
        $adminRole->syncPermissions(Permission::where('guard_name', 'web')->get());
    }
}