<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    /**
     * Seed the application's demo and dummy business data.
     * This seeder is isolated from DatabaseSeeder to ensure fresh
     * deployments never automatically insert demo records.
     */
    public function run(): void
    {
        $this->call([
            CouponSeeder::class,
            ProductSeeder::class,
            OrderSeeder::class,
            ContentPopulatorSeeder::class,
        ]);
    }
}
