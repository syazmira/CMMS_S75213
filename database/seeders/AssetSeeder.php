<?php

namespace Database\Seeders;

use App\Enums\Criticality;
use App\Enums\ServiceStatus;
use App\Models\Asset;
use App\Models\Vessel;
use Illuminate\Database\Seeder;

class AssetSeeder extends Seeder
{
    public function run(): void
    {
        $vessel = Vessel::where('code', 'MV-NR-01')->firstOrFail();

        $assets = [
            ['code' => 'AST-001', 'name' => 'Main Propulsion Diesel Engine', 'subsystem' => 'Propulsion', 'location' => 'Engine room', 'criticality' => Criticality::Critical, 'has_running_hour_meter' => true],
            ['code' => 'AST-002', 'name' => 'Main Reduction Gearbox', 'subsystem' => 'Transmission', 'location' => 'Engine room', 'criticality' => Criticality::High, 'has_running_hour_meter' => true],
            ['code' => 'AST-003', 'name' => 'Diesel Generator No. 1', 'subsystem' => 'Electrical', 'location' => 'Engine room', 'criticality' => Criticality::Critical, 'has_running_hour_meter' => true],
            ['code' => 'AST-004', 'name' => 'Emergency Generator', 'subsystem' => 'Electrical', 'location' => 'Emergency generator space', 'criticality' => Criticality::Critical, 'has_running_hour_meter' => true],
            ['code' => 'AST-005', 'name' => 'Bilge Pump No. 1', 'subsystem' => 'Bilge', 'location' => 'Pump room', 'criticality' => Criticality::High, 'has_running_hour_meter' => true],
            ['code' => 'AST-006', 'name' => 'Main Fire Pump', 'subsystem' => 'Fire', 'location' => 'Engine room', 'criticality' => Criticality::Critical, 'has_running_hour_meter' => false],
            ['code' => 'AST-007', 'name' => 'Steering Gear Unit', 'subsystem' => 'Steering', 'location' => 'Steering gear room', 'criticality' => Criticality::Critical, 'has_running_hour_meter' => true],
            ['code' => 'AST-008', 'name' => 'Sea Water Cooling Pump', 'subsystem' => 'Cooling', 'location' => 'Engine room', 'criticality' => Criticality::High, 'has_running_hour_meter' => true],
            ['code' => 'AST-009', 'name' => 'Main Air Compressor', 'subsystem' => 'Compressed air', 'location' => 'Engine room', 'criticality' => Criticality::Medium, 'has_running_hour_meter' => true],
            ['code' => 'AST-010', 'name' => 'Fuel Oil Purifier', 'subsystem' => 'Fuel', 'location' => 'Engine room', 'criticality' => Criticality::Medium, 'has_running_hour_meter' => true],
        ];

        foreach ($assets as $asset) {
            Asset::updateOrCreate(
                ['code' => $asset['code']],
                [...$asset, 'vessel_id' => $vessel->id, 'service_status' => ServiceStatus::InService],
            );
        }
    }
}
