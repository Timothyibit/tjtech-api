<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleAndPermissionSeeder::class,
        ]);

        $admin = User::firstOrCreate(
            ['email' => 'admin@tjtech.com'],
            [
                'name' => 'Admin Developer',
                'password' => bcrypt('password'),
            ]
        );

        $admin->assignRole('admin');

        $this->call([
            CatalogSeeder::class,
            PortfolioSettingSeeder::class,
            BrandContentSeeder::class,
        ]);
    }
}
