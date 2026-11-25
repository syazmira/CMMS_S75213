<?php

namespace Database\Factories;

use App\Models\SpareItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SpareItem>
 */
class SpareItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('SP-###')),
            'description' => fake()->words(4, true),
            'stock_unit' => fake()->randomElement(['pcs', 'litres', 'kg', 'set']),
            'quantity' => fake()->numberBetween(5, 40),
            'reorder_level' => 5,
        ];
    }

    public function lowStock(): static
    {
        return $this->state(fn () => ['quantity' => 2, 'reorder_level' => 5]);
    }

    public function outOfStock(): static
    {
        return $this->state(fn () => ['quantity' => 0, 'reorder_level' => 5]);
    }
}
