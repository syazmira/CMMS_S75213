<?php

namespace Database\Seeders;

use App\Enums\TriggerType;
use App\Models\Asset;
use App\Models\MaintenancePlan;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class MaintenancePlanSeeder extends Seeder
{
    public function run(): void
    {
        $today = CarbonImmutable::today();

        $plans = [
            [
                'code' => 'PLN-001',
                'asset' => 'AST-006',
                'title' => 'Weekly fire pump operational test',
                'task_description' => 'Start the main fire pump, confirm pressure and record any defects. Synthetic teaching scenario.',
                'trigger_type' => TriggerType::Calendar,
                'interval_days' => 7,
                'interval_hours' => null,
                'last_completed_on' => $today->subDays(3)->toDateString(),
                'last_completed_hours' => null,
            ],
            [
                'code' => 'PLN-002',
                'asset' => 'AST-005',
                'title' => 'Monthly bilge pump test',
                'task_description' => 'Run bilge pump, check suction and discharge, inspect strainer. Synthetic teaching scenario.',
                'trigger_type' => TriggerType::Calendar,
                'interval_days' => 30,
                'interval_hours' => null,
                'last_completed_on' => $today->subDays(40)->toDateString(),
                'last_completed_hours' => null,
            ],
            [
                'code' => 'PLN-003',
                'asset' => 'AST-007',
                'title' => 'Quarterly steering gear inspection',
                'task_description' => 'Inspect hydraulic lines, rams and follow-up gear. Synthetic teaching scenario.',
                'trigger_type' => TriggerType::Calendar,
                'interval_days' => 90,
                'interval_hours' => null,
                'last_completed_on' => $today->subDays(10)->toDateString(),
                'last_completed_hours' => null,
            ],
            [
                'code' => 'PLN-004',
                'asset' => 'AST-001',
                'title' => 'Main engine lubricating oil change',
                'task_description' => 'Replace lubricating oil and filters at the defined running-hour interval. Synthetic teaching scenario.',
                'trigger_type' => TriggerType::RunningHours,
                'interval_days' => null,
                'interval_hours' => '250.00',
                'last_completed_on' => null,
                'last_completed_hours' => '1450.00',
            ],
            [
                'code' => 'PLN-005',
                'asset' => 'AST-003',
                'title' => 'Diesel generator 500-hour service',
                'task_description' => 'Service generator at the 500 running-hour interval. Synthetic teaching scenario.',
                'trigger_type' => TriggerType::RunningHours,
                'interval_days' => null,
                'interval_hours' => '500.00',
                'last_completed_on' => null,
                'last_completed_hours' => '300.00',
            ],
            [
                'code' => 'PLN-006',
                'asset' => 'AST-009',
                'title' => 'Air compressor 200-hour service',
                'task_description' => 'Service compressor and inspect safety valve. Synthetic teaching scenario with no meter reading recorded.',
                'trigger_type' => TriggerType::RunningHours,
                'interval_days' => null,
                'interval_hours' => '200.00',
                'last_completed_on' => null,
                'last_completed_hours' => '100.00',
            ],
            [
                'code' => 'PLN-007',
                'asset' => 'AST-001',
                'title' => 'Main engine valve inspection',
                'task_description' => 'Inspect inlet and exhaust valves at 180 days or 1000 running hours, whichever comes first. Synthetic teaching scenario.',
                'trigger_type' => TriggerType::Dual,
                'interval_days' => 180,
                'interval_hours' => '1000.00',
                'last_completed_on' => $today->subDays(200)->toDateString(),
                'last_completed_hours' => '500.00',
            ],
            [
                'code' => 'PLN-008',
                'asset' => 'AST-007',
                'title' => 'Steering gear overhaul',
                'task_description' => 'Overhaul steering gear at 90 days or 500 running hours, whichever comes first. Synthetic teaching scenario.',
                'trigger_type' => TriggerType::Dual,
                'interval_days' => 90,
                'interval_hours' => '500.00',
                'last_completed_on' => $today->subDays(30)->toDateString(),
                'last_completed_hours' => '2000.00',
            ],
        ];

        foreach ($plans as $plan) {
            $asset = Asset::where('code', $plan['asset'])->firstOrFail();

            MaintenancePlan::updateOrCreate(
                ['code' => $plan['code']],
                [
                    ...collect($plan)->except(['asset'])->all(),
                    'asset_id' => $asset->id,
                    'source_label' => 'Synthetic teaching scenario',
                    'is_active' => true,
                ],
            );
        }
    }
}
