<?php

namespace Tests\Feature;

use App\Enums\DueStatus;
use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\AuditEvent;
use App\Models\MaintenancePlan;
use App\Models\MeterReading;
use App\Models\User;
use App\Services\MaintenanceDueCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MeterReadingAssetEligibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_technician_cannot_record_a_reading_for_an_asset_without_a_meter(): void
    {
        $technician = User::factory()->technician()->create();
        $asset = Asset::factory()->withoutHourMeter()->create();

        $this->actingAs($technician)
            ->post(route('meter-readings.store'), [
                'asset_id' => $asset->getKey(),
                'reading_hours' => '125.50',
                'recorded_at' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertSessionHasErrors('asset_id');

        $this->assertSame(
            'The selected asset does not have a running-hour meter.',
            session('errors')->first('asset_id'),
        );
        $this->assertSame(0, MeterReading::query()->count());
        $this->assertSame(0, AuditEvent::query()->count());
    }

    public function test_chief_engineer_cannot_record_a_reading_for_an_asset_without_a_meter(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $asset = Asset::factory()->withoutHourMeter()->create();

        $this->actingAs($chief)
            ->post(route('meter-readings.store'), [
                'asset_id' => $asset->getKey(),
                'reading_hours' => '125.50',
                'recorded_at' => now()->format('Y-m-d H:i:s'),
                'note' => 'Attempted correction on a non-meter asset.',
            ])
            ->assertSessionHasErrors('asset_id');

        $this->assertSame(
            'The selected asset does not have a running-hour meter.',
            session('errors')->first('asset_id'),
        );
        $this->assertSame(0, MeterReading::query()->count());
        $this->assertSame(0, AuditEvent::query()->count());
    }

    public function test_valid_readings_for_assets_with_meters_still_succeed(): void
    {
        $technician = User::factory()->technician()->create();
        $chief = User::factory()->chiefEngineer()->create();
        $technicianAsset = Asset::factory()->create();
        $chiefAsset = Asset::factory()->create();

        $this->actingAs($technician)
            ->post(route('meter-readings.store'), [
                'asset_id' => $technicianAsset->getKey(),
                'reading_hours' => '125.50',
                'recorded_at' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($chief)
            ->post(route('meter-readings.store'), [
                'asset_id' => $chiefAsset->getKey(),
                'reading_hours' => '260.75',
                'recorded_at' => now()->format('Y-m-d H:i:s'),
                'note' => 'Routine Chief Engineer reading.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, MeterReading::query()->count());
        $this->assertSame('125.50', $technicianAsset->refresh()->currentHours());
        $this->assertSame('260.75', $chiefAsset->refresh()->currentHours());
        $this->assertSame(
            2,
            AuditEvent::query()->where('action', 'meter_reading.recorded')->count(),
        );
    }

    public function test_assets_without_meters_are_excluded_from_the_meter_reading_form(): void
    {
        $technician = User::factory()->technician()->create();
        Asset::factory()->withoutHourMeter()->create([
            'code' => 'AST-NOM',
            'name' => 'Synthetic asset without a meter',
        ]);
        Asset::factory()->create([
            'code' => 'AST-MET',
            'name' => 'Synthetic asset with a meter',
        ]);

        $this->actingAs($technician)
            ->get(route('meter-readings.index'))
            ->assertOk()
            ->assertSee('AST-MET')
            ->assertDontSee('AST-NOM');
    }

    public function test_rejected_submission_does_not_change_latest_reading_or_due_status(): void
    {
        $technician = User::factory()->technician()->create();
        $asset = Asset::factory()->withoutHourMeter()->create();
        $plan = MaintenancePlan::factory()->runningHours('200.00')->create([
            'asset_id' => $asset->getKey(),
            'last_completed_hours' => '100.00',
        ]);

        $calculator = app(MaintenanceDueCalculator::class);
        $this->assertSame(DueStatus::Incomplete, $calculator->calculate($plan)->status);
        $this->assertNull($asset->latestMeterReading);

        $this->actingAs($technician)
            ->post(route('meter-readings.store'), [
                'asset_id' => $asset->getKey(),
                'reading_hours' => '500.00',
                'recorded_at' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertSessionHasErrors('asset_id');

        $asset->refresh();
        $this->assertNull($asset->latestMeterReading);
        $this->assertSame(DueStatus::Incomplete, $calculator->calculate($plan->refresh())->status);
        $this->assertSame(0, MeterReading::query()->count());
        $this->assertSame(0, AuditEvent::query()->count());
    }

    public function test_existing_role_restrictions_remain_unchanged(): void
    {
        $asset = Asset::factory()->create();

        foreach ([UserRole::Viewer, UserRole::Storekeeper, UserRole::Supervisor] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->post(route('meter-readings.store'), [
                    'asset_id' => $asset->getKey(),
                    'reading_hours' => '125.50',
                    'recorded_at' => now()->format('Y-m-d H:i:s'),
                ])
                ->assertForbidden();

            $this->assertSame(0, MeterReading::query()->count());
            $this->assertSame(0, AuditEvent::query()->count());
        }
    }
}
