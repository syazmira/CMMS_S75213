<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\MeterReading;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class MeterReadingSeeder extends Seeder
{
    public function run(): void
    {
        $recorder = User::where('email', 'chief@cmms.test')->firstOrFail();
        $today = CarbonImmutable::today();

        $readings = [
            ['asset' => 'AST-001', 'hours' => '1702.00'],
            ['asset' => 'AST-002', 'hours' => '2200.00'],
            ['asset' => 'AST-003', 'hours' => '800.00'],
            ['asset' => 'AST-004', 'hours' => '410.00'],
            ['asset' => 'AST-005', 'hours' => '3400.00'],
            ['asset' => 'AST-007', 'hours' => '2700.00'],
            ['asset' => 'AST-008', 'hours' => '1850.00'],
            ['asset' => 'AST-010', 'hours' => '960.00'],
        ];

        foreach ($readings as $reading) {
            $asset = Asset::where('code', $reading['asset'])->firstOrFail();

            MeterReading::updateOrCreate(
                [
                    'asset_id' => $asset->id,
                    'recorded_at' => $today->subDays(2)->setTime(8, 0),
                ],
                [
                    'reading_hours' => $reading['hours'],
                    'recorded_by_id' => $recorder->id,
                    'note' => 'Synthetic teaching scenario reading.',
                ],
            );
        }
    }
}
