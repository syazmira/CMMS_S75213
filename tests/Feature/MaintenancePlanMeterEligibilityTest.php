<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AuditEvent;
use App\Models\MaintenancePlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenancePlanMeterEligibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_running_hours_plan_cannot_use_an_asset_without_a_meter(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $asset = Asset::factory()->withoutHourMeter()->create();

        $response = $this->actingAs($chief)->post(route('plans.store'), [
            'asset_id' => $asset->getKey(),
            'code' => 'PLN-HRS-NOM',
            'title' => 'Running-hour plan on meterless asset',
            'task_description' => 'Synthetic teaching scenario.',
            'trigger_type' => 'running_hours',
            'interval_hours' => '250.00',
            'last_completed_hours' => '100.00',
            'is_active' => '1',
        ]);

        $response->assertSessionHasErrors('asset_id');
        $this->assertSame(
            'Running-hour and dual-trigger plans require an asset with a running-hour meter.',
            session('errors')->first('asset_id'),
        );
        $this->assertSame(0, MaintenancePlan::query()->count());
        $this->assertSame(0, AuditEvent::query()->count());
    }

    public function test_dual_plan_cannot_use_an_asset_without_a_meter(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $asset = Asset::factory()->withoutHourMeter()->create();

        $response = $this->actingAs($chief)->post(route('plans.store'), [
            'asset_id' => $asset->getKey(),
            'code' => 'PLN-DUAL-NOM',
            'title' => 'Dual plan on meterless asset',
            'task_description' => 'Synthetic teaching scenario.',
            'trigger_type' => 'dual',
            'interval_days' => 90,
            'interval_hours' => '500.00',
            'last_completed_on' => now()->subDays(30)->toDateString(),
            'last_completed_hours' => '100.00',
            'is_active' => '1',
        ]);

        $response->assertSessionHasErrors('asset_id');
        $this->assertSame(
            'Running-hour and dual-trigger plans require an asset with a running-hour meter.',
            session('errors')->first('asset_id'),
        );
        $this->assertSame(0, MaintenancePlan::query()->count());
        $this->assertSame(0, AuditEvent::query()->count());
    }

    public function test_calendar_plan_can_use_an_asset_without_a_meter(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $asset = Asset::factory()->withoutHourMeter()->create();

        $response = $this->actingAs($chief)->post(route('plans.store'), [
            'asset_id' => $asset->getKey(),
            'code' => 'PLN-CAL-NOM',
            'title' => 'Calendar plan on meterless asset',
            'task_description' => 'Synthetic teaching scenario.',
            'trigger_type' => 'calendar',
            'interval_days' => 30,
            'last_completed_on' => now()->subDays(10)->toDateString(),
            'is_active' => '1',
        ]);

        $plan = MaintenancePlan::query()->sole();

        $response->assertRedirect(route('plans.show', $plan));
        $response->assertSessionHasNoErrors();
        $this->assertSame($asset->getKey(), $plan->asset_id);
        $this->assertSame('calendar', $plan->trigger_type->value);
        $this->assertSame(1, AuditEvent::query()->where('action', 'maintenance_plan.created')->count());
    }

    public function test_running_hours_and_dual_plans_can_use_an_asset_with_a_meter(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $runningAsset = Asset::factory()->create();
        $dualAsset = Asset::factory()->create();

        $this->actingAs($chief)
            ->post(route('plans.store'), [
                'asset_id' => $runningAsset->getKey(),
                'code' => 'PLN-HRS-MET',
                'title' => 'Running-hour plan on metered asset',
                'task_description' => 'Synthetic teaching scenario.',
                'trigger_type' => 'running_hours',
                'interval_hours' => '250.00',
                'last_completed_hours' => '100.00',
                'is_active' => '1',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($chief)
            ->post(route('plans.store'), [
                'asset_id' => $dualAsset->getKey(),
                'code' => 'PLN-DUAL-MET',
                'title' => 'Dual plan on metered asset',
                'task_description' => 'Synthetic teaching scenario.',
                'trigger_type' => 'dual',
                'interval_days' => 90,
                'interval_hours' => '500.00',
                'last_completed_on' => now()->subDays(30)->toDateString(),
                'last_completed_hours' => '100.00',
                'is_active' => '1',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, MaintenancePlan::query()->count());
        $this->assertSame(2, AuditEvent::query()->where('action', 'maintenance_plan.created')->count());
    }

    public function test_switching_an_existing_plan_to_running_hours_rejects_a_meterless_asset(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $asset = Asset::factory()->withoutHourMeter()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create([
            'asset_id' => $asset->getKey(),
            'code' => 'PLN-SWITCH-NOM',
            'title' => 'Calendar plan to switch',
            'task_description' => 'Synthetic teaching scenario.',
        ]);

        $response = $this->actingAs($chief)->patch(route('plans.update', $plan), [
            'asset_id' => $asset->getKey(),
            'code' => $plan->code,
            'title' => $plan->title,
            'task_description' => $plan->task_description,
            'trigger_type' => 'running_hours',
            'interval_hours' => '250.00',
            'last_completed_hours' => '100.00',
            'is_active' => '1',
        ]);

        $response->assertSessionHasErrors('asset_id');
        $this->assertSame(
            'Running-hour and dual-trigger plans require an asset with a running-hour meter.',
            session('errors')->first('asset_id'),
        );

        $plan->refresh();

        $this->assertSame('calendar', $plan->trigger_type->value);
        $this->assertSame(30, $plan->interval_days);
        $this->assertSame(0, AuditEvent::query()->count());
    }
}
