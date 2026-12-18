<?php

namespace Tests\Feature;

use App\Enums\TriggerType;
use App\Models\Asset;
use App\Models\MaintenancePlan;
use App\Models\MeterReading;
use App\Services\AssetMeterCapability;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AssetMeterCapabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_calendar_trigger_is_allowed_on_an_asset_without_a_meter(): void
    {
        $asset = Asset::factory()->withoutHourMeter()->create();
        $capability = app(AssetMeterCapability::class);

        $capability->assertSupportsTrigger($asset, TriggerType::Calendar);

        $this->addToAssertionCount(1);
    }

    public function test_running_hour_and_dual_triggers_require_a_metered_asset(): void
    {
        $unmetered = Asset::factory()->withoutHourMeter()->create();
        $metered = Asset::factory()->create();
        $capability = app(AssetMeterCapability::class);

        $capability->assertSupportsTrigger($metered, TriggerType::RunningHours);
        $capability->assertSupportsTrigger($metered, TriggerType::Dual);

        foreach ([TriggerType::RunningHours, TriggerType::Dual] as $trigger) {
            $this->assertValidationMessage(
                'asset_id',
                AssetMeterCapability::METER_REQUIRED_FOR_TRIGGER,
                fn () => $capability->assertSupportsTrigger($unmetered, $trigger),
            );
        }
    }

    public function test_meter_reading_requires_a_metered_asset(): void
    {
        $unmetered = Asset::factory()->withoutHourMeter()->create();
        $metered = Asset::factory()->create();
        $capability = app(AssetMeterCapability::class);

        $capability->assertHasMeterForReading($metered);

        $this->assertValidationMessage(
            'asset_id',
            AssetMeterCapability::METER_REQUIRED_FOR_READING,
            fn () => $capability->assertHasMeterForReading($unmetered),
        );
    }

    public function test_meter_removal_is_blocked_by_an_existing_reading(): void
    {
        $asset = Asset::factory()->create();
        MeterReading::factory()->create(['asset_id' => $asset->getKey()]);

        $this->assertValidationMessage(
            'has_running_hour_meter',
            AssetMeterCapability::METER_REMOVAL_BLOCKED,
            fn () => app(AssetMeterCapability::class)->assertCanRemoveMeter($asset),
        );
    }

    public function test_meter_removal_is_blocked_by_running_hour_and_dual_plans(): void
    {
        $runningAsset = Asset::factory()->create();
        MaintenancePlan::factory()->runningHours()->create(['asset_id' => $runningAsset->getKey()]);

        $dualAsset = Asset::factory()->create();
        MaintenancePlan::factory()->dual()->create(['asset_id' => $dualAsset->getKey()]);

        $capability = app(AssetMeterCapability::class);

        $this->assertValidationMessage(
            'has_running_hour_meter',
            AssetMeterCapability::METER_REMOVAL_BLOCKED,
            fn () => $capability->assertCanRemoveMeter($runningAsset),
        );

        $this->assertValidationMessage(
            'has_running_hour_meter',
            AssetMeterCapability::METER_REMOVAL_BLOCKED,
            fn () => $capability->assertCanRemoveMeter($dualAsset),
        );
    }

    public function test_meter_removal_is_allowed_with_only_calendar_plans_or_no_dependents(): void
    {
        $emptyAsset = Asset::factory()->create();
        $calendarAsset = Asset::factory()->create();
        MaintenancePlan::factory()->calendar()->create(['asset_id' => $calendarAsset->getKey()]);

        $capability = app(AssetMeterCapability::class);

        $capability->assertCanRemoveMeter($emptyAsset);
        $capability->assertCanRemoveMeter($calendarAsset);

        $this->addToAssertionCount(1);
    }

    private function assertValidationMessage(string $field, string $expected, Closure $callback): void
    {
        try {
            $callback();
            $this->fail('Expected a validation exception was not thrown.');
        } catch (ValidationException $exception) {
            $this->assertSame($expected, $exception->errors()[$field][0] ?? null);
        }
    }
}
