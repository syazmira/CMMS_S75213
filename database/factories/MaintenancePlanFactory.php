<?php

namespace Database\Factories;

use App\Enums\TriggerType;
use App\Models\Asset;
use App\Models\MaintenancePlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenancePlan>
 */
class MaintenancePlanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'asset_id' => Asset::factory(),
            'code' => strtoupper(fake()->unique()->bothify('PLN-###')),
            'title' => fake()->sentence(4),
            'task_description' => fake()->sentence(12),
            'trigger_type' => TriggerType::Calendar,
            'interval_days' => 30,
            'interval_hours' => null,
            'last_completed_on' => now()->subDays(10)->toDateString(),
            'last_completed_hours' => null,
            'source_label' => 'Synthetic teaching scenario',
            'is_active' => true,
        ];
    }

    public function calendar(int $intervalDays = 30): static
    {
        return $this->state(fn () => [
            'trigger_type' => TriggerType::Calendar,
            'interval_days' => $intervalDays,
            'interval_hours' => null,
            'last_completed_on' => now()->subDays(intdiv($intervalDays, 2))->toDateString(),
            'last_completed_hours' => null,
        ]);
    }

    public function runningHours(string $intervalHours = '250.00'): static
    {
        return $this->state(fn () => [
            'trigger_type' => TriggerType::RunningHours,
            'interval_days' => null,
            'interval_hours' => $intervalHours,
            'last_completed_on' => null,
            'last_completed_hours' => '100.00',
        ]);
    }

    public function dual(int $intervalDays = 90, string $intervalHours = '500.00'): static
    {
        return $this->state(fn () => [
            'trigger_type' => TriggerType::Dual,
            'interval_days' => $intervalDays,
            'interval_hours' => $intervalHours,
            'last_completed_on' => now()->subDays(intdiv($intervalDays, 3))->toDateString(),
            'last_completed_hours' => '100.00',
        ]);
    }
}
