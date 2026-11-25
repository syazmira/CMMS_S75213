<?php

namespace Database\Seeders;

use App\Enums\WorkOrderState;
use App\Models\MaintenancePlan;
use App\Models\User;
use App\Models\WorkOrder;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class WorkOrderSeeder extends Seeder
{
    public function run(): void
    {
        $chief = User::where('email', 'chief@cmms.test')->firstOrFail();
        $technician = User::where('email', 'technician@cmms.test')->firstOrFail();
        $today = CarbonImmutable::today();

        $definitions = [
            [
                'plan' => 'PLN-001',
                'state' => WorkOrderState::Open,
                'assigned_to_id' => $technician->id,
                'created_by_id' => $chief->id,
            ],
            [
                'plan' => 'PLN-003',
                'state' => WorkOrderState::Open,
                'assigned_to_id' => $technician->id,
                'created_by_id' => $chief->id,
            ],
            [
                'plan' => 'PLN-004',
                'state' => WorkOrderState::InProgress,
                'assigned_to_id' => $technician->id,
                'created_by_id' => $chief->id,
                'started_at' => $today->subDays(2)->setTime(9, 0),
                'started_by_id' => $technician->id,
            ],
            [
                'plan' => 'PLN-002',
                'state' => WorkOrderState::Submitted,
                'assigned_to_id' => $technician->id,
                'created_by_id' => $chief->id,
                'started_at' => $today->subDays(3)->setTime(9, 0),
                'started_by_id' => $technician->id,
                'submitted_at' => $today->subDays(1)->setTime(14, 0),
                'submitted_by_id' => $technician->id,
                'completed_on' => $today->subDays(1)->toDateString(),
                'completed_hours' => null,
                'completion_evidence' => 'Bilge pump tested, strainer cleaned. Synthetic teaching scenario evidence.',
            ],
            [
                'plan' => 'PLN-005',
                'state' => WorkOrderState::Closed,
                'assigned_to_id' => $technician->id,
                'created_by_id' => $chief->id,
                'started_at' => $today->subDays(10)->setTime(8, 0),
                'started_by_id' => $technician->id,
                'submitted_at' => $today->subDays(9)->setTime(16, 0),
                'submitted_by_id' => $technician->id,
                'completed_on' => $today->subDays(9)->toDateString(),
                'completed_hours' => '300.00',
                'completion_evidence' => 'Generator service completed and tested. Synthetic teaching scenario evidence.',
                'closed_at' => $today->subDays(8)->setTime(10, 0),
                'approved_by_id' => $chief->id,
            ],
            [
                'plan' => 'PLN-008',
                'state' => WorkOrderState::Closed,
                'assigned_to_id' => $technician->id,
                'created_by_id' => $chief->id,
                'started_at' => $today->subDays(35)->setTime(8, 0),
                'started_by_id' => $technician->id,
                'submitted_at' => $today->subDays(31)->setTime(16, 0),
                'submitted_by_id' => $technician->id,
                'completed_on' => $today->subDays(30)->toDateString(),
                'completed_hours' => '2000.00',
                'completion_evidence' => 'Steering gear overhaul completed. Synthetic teaching scenario evidence.',
                'closed_at' => $today->subDays(29)->setTime(10, 0),
                'approved_by_id' => $chief->id,
            ],
        ];

        foreach ($definitions as $definition) {
            $plan = MaintenancePlan::where('code', $definition['plan'])->firstOrFail();

            $workOrder = WorkOrder::updateOrCreate(
                ['maintenance_plan_id' => $plan->id, 'state' => $definition['state']],
                [...collect($definition)->except(['plan'])->all()],
            );

            if ($definition['state'] === WorkOrderState::InProgress) {
                $workOrder->histories()->firstOrCreate(
                    [
                        'from_state' => WorkOrderState::Open->value,
                        'to_state' => WorkOrderState::InProgress->value,
                    ],
                    [
                        'actor_id' => $technician->id,
                        'reason' => 'Synthetic teaching scenario start.',
                    ],
                );
            }

            if (in_array($definition['state'], [WorkOrderState::Submitted, WorkOrderState::Closed], true)) {
                $workOrder->histories()->firstOrCreate(
                    [
                        'from_state' => WorkOrderState::InProgress->value,
                        'to_state' => WorkOrderState::Submitted->value,
                    ],
                    [
                        'actor_id' => $technician->id,
                        'reason' => 'Synthetic teaching scenario submission.',
                    ],
                );

                $submission = $workOrder->submissions()->firstOrCreate(
                    [
                        'submitted_at' => $definition['submitted_at'],
                    ],
                    [
                        'submitted_by_id' => $technician->id,
                        'completed_on' => $definition['completed_on'],
                        'completed_hours' => $definition['completed_hours'],
                        'completion_evidence' => $definition['completion_evidence'],
                    ],
                );
            }

            if ($definition['state'] === WorkOrderState::Closed) {
                $workOrder->histories()->firstOrCreate(
                    [
                        'from_state' => WorkOrderState::Submitted->value,
                        'to_state' => WorkOrderState::Closed->value,
                    ],
                    [
                        'actor_id' => $chief->id,
                        'reason' => 'Synthetic teaching scenario approval.',
                    ],
                );

                $submission->update(['closed_at' => $definition['closed_at']]);
            }
        }
    }
}
