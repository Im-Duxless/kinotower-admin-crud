<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            GenderSeeder::class,
            CategorySeeder::class,
            CountrySeeder::class,
            AdminSeeder::class,
            DemoModerationSeeder::class,
        ]);
    }
}
