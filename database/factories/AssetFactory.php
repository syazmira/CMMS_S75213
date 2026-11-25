<?php

namespace Database\Factories;

use App\Enums\Criticality;
use App\Enums\ServiceStatus;
use App\Models\Asset;
use App\Models\Vessel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Asset>
 */
class AssetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'vessel_id' => Vessel::factory(),
            'code' => strtoupper(fake()->unique()->bothify('AST-###')),
            'name' => fake()->words(3, true),
            'subsystem' => fake()->randomElement(['Propulsion', 'Electrical', 'Bilge', 'Fire', 'Steering']),
            'location' => fake()->randomElement(['Engine room', 'Bridge', 'Steering gear room', 'Pump room']),
            'criticality' => Criticality::Medium,
            'service_status' => ServiceStatus::InService,
            'has_running_hour_meter' => true,
        ];
    }

    public function withoutHourMeter(): static
    {
        return $this->state(fn () => ['has_running_hour_meter' => false]);
    }
}
