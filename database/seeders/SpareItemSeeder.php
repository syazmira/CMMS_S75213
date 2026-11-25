<?php

namespace Database\Seeders;

use App\Enums\SpareMovementType;
use App\Models\MaintenancePlan;
use App\Models\SpareItem;
use App\Models\SpareMovement;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Database\Seeder;

class SpareItemSeeder extends Seeder
{
    public function run(): void
    {
        $chief = User::where('email', 'chief@cmms.test')->firstOrFail();

        $items = [
            ['code' => 'SP-001', 'description' => 'Main engine lubricating oil filter', 'stock_unit' => 'pcs', 'quantity' => '12.00', 'reorder_level' => '4.00'],
            ['code' => 'SP-002', 'description' => 'Diesel generator fuel filter', 'stock_unit' => 'pcs', 'quantity' => '3.00', 'reorder_level' => '4.00'],
            ['code' => 'SP-003', 'description' => 'Lubricating oil SAE 30', 'stock_unit' => 'litres', 'quantity' => '80.00', 'reorder_level' => '20.00'],
            ['code' => 'SP-004', 'description' => 'Engine coolant concentrate', 'stock_unit' => 'litres', 'quantity' => '10.00', 'reorder_level' => '15.00'],
            ['code' => 'SP-005', 'description' => 'Steering gear gasket set', 'stock_unit' => 'set', 'quantity' => '0.00', 'reorder_level' => '2.00'],
            ['code' => 'SP-006', 'description' => 'Sea water pump impeller', 'stock_unit' => 'pcs', 'quantity' => '6.00', 'reorder_level' => '2.00'],
        ];

        foreach ($items as $item) {
            SpareItem::updateOrCreate(['code' => $item['code']], $item);
        }

        $generatorOrder = $this->workOrderForPlan('PLN-005');
        $steeringOrder = $this->workOrderForPlan('PLN-008');

        $movements = [
            ['spare' => 'SP-001', 'work_order_id' => $generatorOrder?->id, 'quantity_delta' => '-2.00', 'movement_type' => SpareMovementType::Issue, 'note' => 'Issued for generator service. Synthetic teaching scenario.'],
            ['spare' => 'SP-003', 'work_order_id' => $steeringOrder?->id, 'quantity_delta' => '-20.00', 'movement_type' => SpareMovementType::Issue, 'note' => 'Issued for steering gear overhaul. Synthetic teaching scenario.'],
            ['spare' => 'SP-002', 'work_order_id' => null, 'quantity_delta' => '5.00', 'movement_type' => SpareMovementType::Receipt, 'note' => 'Stock receipt. Synthetic teaching scenario.'],
        ];

        foreach ($movements as $movement) {
            $spare = SpareItem::where('code', $movement['spare'])->firstOrFail();

            SpareMovement::firstOrCreate(
                [
                    'spare_item_id' => $spare->id,
                    'movement_type' => $movement['movement_type']->value,
                    'note' => $movement['note'],
                ],
                [
                    'work_order_id' => $movement['work_order_id'],
                    'quantity_delta' => $movement['quantity_delta'],
                    'actor_id' => $chief->id,
                    'occurred_at' => now()->subDays(5),
                ],
            );
        }
    }

    private function workOrderForPlan(string $planCode): ?WorkOrder
    {
        $plan = MaintenancePlan::where('code', $planCode)->first();

        return $plan?->workOrders()->where('state', 'closed')->first();
    }
}
