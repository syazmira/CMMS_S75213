<?php

namespace Database\Seeders;

use App\Models\Vessel;
use Illuminate\Database\Seeder;

class VesselSeeder extends Seeder
{
    public function run(): void
    {
        Vessel::updateOrCreate(
            ['code' => 'MV-NR-01'],
            [
                'name' => 'MV Northern Resolute',
                'description' => 'Synthetic teaching scenario. Fictional coastal training vessel used to demonstrate the ship CMMS workflow.',
            ],
        );
    }
}
