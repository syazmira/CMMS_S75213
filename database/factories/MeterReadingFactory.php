<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\MeterReading;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MeterReading>
 */
class MeterReadingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'asset_id' => Asset::factory(),
            'reading_hours' => fake()->randomFloat(2, 100, 5000),
            'recorded_at' => now(),
            'recorded_by_id' => User::factory(),
            'note' => null,
        ];
    }
}
