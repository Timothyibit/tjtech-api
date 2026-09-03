<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Run your roles seeder first to ensure system permissions exist
        $this->call([
            RoleAndPermissionSeeder::class,
        ]);

        $this->command->info('Generating Core Admin User...');
        
        // 2. Safely create your single admin user
        $admin = User::firstOrCreate(
            ['email' => 'admin@tjtech.com'],
            [
                'name' => 'Admin Developer',
                'password' => bcrypt('password'),
            ]
        );

        // 3. Attach the Spatie admin role to your account
        $admin->assignRole('admin');

        $this->command->info('SUCCESS: Database reset with zero dummy data!');
    }
}