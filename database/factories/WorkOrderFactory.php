<?php

namespace Database\Factories;

use App\Enums\WorkOrderState;
use App\Models\MaintenancePlan;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkOrder>
 */
class WorkOrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'maintenance_plan_id' => MaintenancePlan::factory(),
            'state' => WorkOrderState::Open,
            'assigned_to_id' => User::factory()->technician(),
            'created_by_id' => User::factory()->chiefEngineer(),
        ];
    }

    public function inProgress(): static
    {
        return $this->state(fn () => [
            'state' => WorkOrderState::InProgress,
            'started_at' => now()->subDay(),
            'started_by_id' => User::factory()->technician(),
        ]);
    }

    public function submitted(): static
    {
        return $this->state(fn () => [
            'state' => WorkOrderState::Submitted,
            'started_at' => now()->subDays(2),
            'submitted_at' => now()->subDay(),
            'submitted_by_id' => User::factory()->technician(),
            'completed_on' => now()->subDay()->toDateString(),
            'completed_hours' => '150.00',
            'completion_evidence' => 'Synthetic completion evidence for testing.',
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn () => [
            'state' => WorkOrderState::Closed,
            'started_at' => now()->subDays(3),
            'submitted_at' => now()->subDays(2),
            'submitted_by_id' => User::factory()->technician(),
            'completed_on' => now()->subDays(2)->toDateString(),
            'completed_hours' => '150.00',
            'completion_evidence' => 'Synthetic completion evidence for testing.',
            'closed_at' => now()->subDay(),
            'approved_by_id' => User::factory()->chiefEngineer(),
        ]);
    }
}
