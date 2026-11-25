<?php

namespace Database\Seeders;

use App\Enums\WorkOrderState;
use App\Models\AuditEvent;
use App\Models\MaintenancePlan;
use App\Models\SpareItem;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Database\Seeder;

class AuditEventSeeder extends Seeder
{
    public function run(): void
    {
        $chief = User::where('email', 'chief@cmms.test')->firstOrFail();

        foreach (['PLN-005', 'PLN-008'] as $planCode) {
            $plan = MaintenancePlan::where('code', $planCode)->firstOrFail();
            $workOrder = WorkOrder::where('maintenance_plan_id', $plan->id)
                ->where('state', WorkOrderState::Closed)
                ->firstOrFail();

            AuditEvent::firstOrCreate(
                [
                    'action' => 'work_order.closed',
                    'auditable_type' => $workOrder->getMorphClass(),
                    'auditable_id' => $workOrder->getKey(),
                ],
                [
                    'actor_id' => $chief->id,
                    'reason' => 'Synthetic teaching scenario approval.',
                    'changes' => [
                        'state' => ['from' => 'submitted', 'to' => 'closed'],
                        'completed_on' => $workOrder->completed_on?->toDateString(),
                    ],
                    'created_at' => $workOrder->closed_at ?? now(),
                ],
            );

            AuditEvent::firstOrCreate(
                [
                    'action' => 'maintenance_plan.baseline_advanced',
                    'auditable_type' => $plan->getMorphClass(),
                    'auditable_id' => $plan->getKey(),
                ],
                [
                    'actor_id' => $chief->id,
                    'reason' => 'Baseline advanced on closure of WO-'.$workOrder->id.'.',
                    'changes' => [
                        'last_completed_on' => $plan->last_completed_on?->toDateString(),
                        'last_completed_hours' => $plan->last_completed_hours,
                    ],
                    'created_at' => $workOrder->closed_at ?? now(),
                ],
            );
        }

        $spare = SpareItem::where('code', 'SP-002')->firstOrFail();

        AuditEvent::firstOrCreate(
            [
                'action' => 'spare.receipt',
                'auditable_type' => $spare->getMorphClass(),
                'auditable_id' => $spare->getKey(),
            ],
            [
                'actor_id' => $chief->id,
                'reason' => 'Stock receipt recorded. Synthetic teaching scenario.',
                'changes' => ['quantity_delta' => '5.00'],
                'created_at' => now()->subDays(5),
            ],
        );
    }
}
