<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Data master wajib. Data demo (akun, trip, order) ada di DemoSeeder:
     * php artisan db:seed --class=DemoSeeder
     */
    public function run(): void
    {
        $this->call([
            CitySeeder::class,
            CategorySeeder::class,
            SettingSeeder::class,
        ]);
    }
}
