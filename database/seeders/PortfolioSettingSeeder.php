<?php

namespace Database\Seeders;

use App\Models\PortfolioSetting;
use App\Support\PortfolioDefaults;
use Illuminate\Database\Seeder;

class PortfolioSettingSeeder extends Seeder
{
    public function run(): void
    {
        foreach (PortfolioDefaults::all() as $section => $payload) {
            PortfolioSetting::firstOrCreate(
                ['section' => $section],
                ['payload' => $payload]
            );
        }
    }
}
