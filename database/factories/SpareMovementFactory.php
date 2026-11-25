<?php

namespace Database\Factories;

use App\Enums\SpareMovementType;
use App\Models\SpareItem;
use App\Models\SpareMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SpareMovement>
 */
class SpareMovementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'spare_item_id' => SpareItem::factory(),
            'work_order_id' => null,
            'quantity_delta' => 1,
            'movement_type' => SpareMovementType::Issue,
            'actor_id' => User::factory()->chiefEngineer(),
            'occurred_at' => now(),
            'note' => null,
        ];
    }
}
