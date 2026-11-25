<?php

namespace Database\Factories;

use App\Models\Vessel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vessel>
 */
class VesselFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'MV-'.fake()->unique()->numerify('###'),
            'name' => 'MV '.fake()->lastName(),
            'description' => 'Synthetic teaching scenario vessel.',
        ];
    }
}
