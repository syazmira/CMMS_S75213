<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderSubmission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkOrderSubmission>
 */
class WorkOrderSubmissionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'work_order_id' => WorkOrder::factory(),
            'submitted_by_id' => User::factory()->technician(),
            'submitted_at' => now(),
            'completed_on' => now()->toDateString(),
            'completed_hours' => '150.00',
            'completion_evidence' => 'Synthetic completion evidence for testing.',
        ];
    }
}
