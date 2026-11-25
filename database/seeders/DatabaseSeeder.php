<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            VesselSeeder::class,
            AssetSeeder::class,
            MaintenancePlanSeeder::class,
            MeterReadingSeeder::class,
            WorkOrderSeeder::class,
            SpareItemSeeder::class,
            AuditEventSeeder::class,
        ]);
    }
}
