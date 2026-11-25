<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkOrderHistory>
 */
class WorkOrderHistoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'work_order_id' => WorkOrder::factory(),
            'from_state' => 'open',
            'to_state' => 'in_progress',
            'actor_id' => User::factory()->technician(),
            'reason' => null,
            'metadata' => null,
        ];
    }
}
