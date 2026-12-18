<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AuditEvent;
use App\Models\MaintenancePlan;
use App\Models\MeterReading;
use App\Models\User;
use App\Models\Vessel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_chief_engineer_asset_creation_records_audit_event(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $vessel = Vessel::factory()->create();

        $response = $this->actingAs($chief)->post(route('assets.store'), [
            'vessel_id' => $vessel->id,
            'code' => 'AST-901',
            'name' => 'Synthetic main engine',
            'subsystem' => 'Propulsion',
            'location' => 'Engine room',
            'criticality' => 'high',
            'service_status' => 'under_maintenance',
        ]);

        $asset = Asset::query()->where('code', 'AST-901')->firstOrFail();

        $response->assertRedirect(route('assets.show', $asset));
        $this->assertModelExists($asset);
        $this->assertFalse($asset->has_running_hour_meter);

        $this->assertSame(1, AuditEvent::query()->count());

        $event = AuditEvent::query()->sole();

        $this->assertSame('asset.created', $event->action);
        $this->assertSame($chief->id, $event->actor_id);
        $this->assertSame($asset->getMorphClass(), $event->auditable_type);
        $this->assertSame($asset->id, $event->auditable_id);
        $this->assertNull($event->reason);
        $this->assertSame([
            'vessel_id' => $vessel->id,
            'code' => 'AST-901',
            'name' => 'Synthetic main engine',
            'subsystem' => 'Propulsion',
            'location' => 'Engine room',
            'criticality' => 'high',
            'service_status' => 'under_maintenance',
            'has_running_hour_meter' => false,
        ], $event->changes);
    }

    public function test_chief_engineer_asset_update_records_changed_fields_with_before_and_after_values(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $vessel = Vessel::factory()->create();
        $asset = Asset::factory()->create([
            'vessel_id' => $vessel->id,
            'code' => 'AST-910',
            'name' => 'Original asset',
            'subsystem' => 'Electrical',
            'location' => 'Bridge',
            'criticality' => 'low',
            'service_status' => 'in_service',
            'has_running_hour_meter' => false,
        ]);

        $response = $this->actingAs($chief)->patch(route('assets.update', $asset), [
            'vessel_id' => $vessel->id,
            'code' => 'AST-910',
            'name' => 'Updated asset',
            'subsystem' => 'Electrical',
            'location' => null,
            'criticality' => 'critical',
            'service_status' => 'withdrawn',
            'has_running_hour_meter' => '1',
        ]);

        $response->assertRedirect(route('assets.show', $asset));

        $asset->refresh();
        $this->assertSame('Updated asset', $asset->name);
        $this->assertSame('critical', $asset->criticality->value);
        $this->assertSame('withdrawn', $asset->service_status->value);
        $this->assertTrue($asset->has_running_hour_meter);

        $this->assertSame(1, AuditEvent::query()->count());

        $event = AuditEvent::query()->sole();

        $this->assertSame('asset.updated', $event->action);
        $this->assertSame($chief->id, $event->actor_id);
        $this->assertSame($asset->getMorphClass(), $event->auditable_type);
        $this->assertSame($asset->id, $event->auditable_id);
        $this->assertNull($event->reason);
        $this->assertSame([
            'name' => ['from' => 'Original asset', 'to' => 'Updated asset'],
            'location' => ['from' => 'Bridge', 'to' => null],
            'criticality' => ['from' => 'low', 'to' => 'critical'],
            'service_status' => ['from' => 'in_service', 'to' => 'withdrawn'],
            'has_running_hour_meter' => ['from' => false, 'to' => true],
        ], $event->changes);
    }

    public function test_asset_update_without_business_changes_records_no_change_summary(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $vessel = Vessel::factory()->create();
        $asset = Asset::factory()->create([
            'vessel_id' => $vessel->id,
            'code' => 'AST-920',
            'name' => 'Unchanged asset',
            'subsystem' => 'Bilge',
            'location' => null,
            'criticality' => 'medium',
            'service_status' => 'in_service',
            'has_running_hour_meter' => false,
        ]);

        $response = $this->actingAs($chief)->patch(route('assets.update', $asset), [
            'vessel_id' => $vessel->id,
            'code' => 'AST-920',
            'name' => 'Unchanged asset',
            'subsystem' => 'Bilge',
            'location' => null,
            'criticality' => 'medium',
            'service_status' => 'in_service',
        ]);

        $response->assertRedirect(route('assets.show', $asset));

        $this->assertSame(1, AuditEvent::query()->count());

        $event = AuditEvent::query()->sole();

        $this->assertSame('asset.updated', $event->action);
        $this->assertSame($chief->id, $event->actor_id);
        $this->assertSame($asset->id, $event->auditable_id);
        $this->assertNull($event->changes);
    }

    public function test_non_chief_roles_cannot_create_or_update_assets_and_no_audit_events_are_written(): void
    {
        $vessel = Vessel::factory()->create();
        $asset = Asset::factory()->create([
            'vessel_id' => $vessel->id,
            'code' => 'AST-930',
            'name' => 'Protected asset',
            'subsystem' => 'Fire',
            'location' => 'Pump room',
            'criticality' => 'high',
            'service_status' => 'in_service',
            'has_running_hour_meter' => true,
        ]);

        $payload = [
            'vessel_id' => $vessel->id,
            'code' => 'AST-931',
            'name' => 'Unauthorized asset',
            'subsystem' => 'Fire',
            'location' => 'Pump room',
            'criticality' => 'low',
            'service_status' => 'withdrawn',
        ];

        $nonChiefUsers = [
            User::factory()->viewer()->create(),
            User::factory()->technician()->create(),
            User::factory()->storekeeper()->create(),
            User::factory()->supervisor()->create(),
        ];

        foreach ($nonChiefUsers as $user) {
            $this->actingAs($user)->post(route('assets.store'), $payload)->assertForbidden();
            $this->actingAs($user)->patch(route('assets.update', $asset), $payload)->assertForbidden();
        }

        $this->assertSame(1, Asset::query()->count());
        $this->assertSame('AST-930', $asset->refresh()->code);
        $this->assertSame('Protected asset', $asset->name);
        $this->assertSame('high', $asset->criticality->value);
        $this->assertSame('in_service', $asset->service_status->value);
        $this->assertTrue($asset->has_running_hour_meter);
        $this->assertSame(0, AuditEvent::query()->count());
    }

    public function test_invalid_asset_creation_and_update_write_no_audit_events(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $vessel = Vessel::factory()->create();
        $asset = Asset::factory()->create([
            'vessel_id' => $vessel->id,
            'code' => 'AST-940',
            'name' => 'Valid existing asset',
            'subsystem' => 'Steering',
            'location' => 'Steering gear room',
            'criticality' => 'medium',
            'service_status' => 'in_service',
            'has_running_hour_meter' => true,
        ]);

        $createResponse = $this->actingAs($chief)->post(route('assets.store'), []);

        $createResponse->assertSessionHasErrors([
            'vessel_id',
            'code',
            'name',
            'subsystem',
            'criticality',
            'service_status',
        ]);
        $this->assertSame(1, Asset::query()->count());

        $updateResponse = $this->actingAs($chief)->patch(route('assets.update', $asset), [
            'vessel_id' => $vessel->id,
            'code' => 'AST-940',
            'name' => '',
            'subsystem' => 'Steering',
            'location' => 'Steering gear room',
            'criticality' => 'extreme',
            'service_status' => 'lost',
            'has_running_hour_meter' => '1',
        ]);

        $updateResponse->assertSessionHasErrors(['name', 'criticality', 'service_status']);

        $asset->refresh();
        $this->assertSame('Valid existing asset', $asset->name);
        $this->assertSame('medium', $asset->criticality->value);
        $this->assertSame('in_service', $asset->service_status->value);
        $this->assertSame(0, AuditEvent::query()->count());
    }

    public function test_meter_capability_cannot_be_removed_while_meter_readings_exist(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $vessel = Vessel::factory()->create();
        $asset = Asset::factory()->create([
            'vessel_id' => $vessel->id,
            'code' => 'AST-950',
            'name' => 'Metered protected asset',
            'subsystem' => 'Propulsion',
            'location' => 'Engine room',
            'criticality' => 'high',
            'service_status' => 'in_service',
            'has_running_hour_meter' => true,
        ]);
        MeterReading::factory()->create([
            'asset_id' => $asset->id,
            'recorded_by_id' => $chief->id,
        ]);

        $response = $this->actingAs($chief)->patch(route('assets.update', $asset), [
            'vessel_id' => $vessel->id,
            'code' => 'AST-950',
            'name' => 'Attempted rename',
            'subsystem' => 'Propulsion',
            'location' => 'Engine room',
            'criticality' => 'high',
            'service_status' => 'in_service',
        ]);

        $response->assertSessionHasErrors('has_running_hour_meter');
        $this->assertSame(
            'The running-hour meter cannot be removed while meter readings or running-hour/dual-trigger maintenance plans exist for this asset.',
            session('errors')->first('has_running_hour_meter'),
        );

        $asset->refresh();

        $this->assertTrue($asset->has_running_hour_meter);
        $this->assertSame('Metered protected asset', $asset->name);
        $this->assertSame(1, MeterReading::query()->count());
        $this->assertSame(0, AuditEvent::query()->count());
    }

    public function test_meter_capability_cannot_be_removed_while_running_hour_or_dual_plans_exist(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $vessel = Vessel::factory()->create();

        foreach (['runningHours', 'dual'] as $factoryState) {
            $asset = Asset::factory()->create([
                'vessel_id' => $vessel->id,
                'code' => $factoryState === 'runningHours' ? 'AST-951' : 'AST-952',
                'name' => 'Metered asset with hour plan',
                'subsystem' => 'Propulsion',
                'location' => 'Engine room',
                'criticality' => 'medium',
                'service_status' => 'in_service',
                'has_running_hour_meter' => true,
            ]);
            MaintenancePlan::factory()->{$factoryState}()->create([
                'asset_id' => $asset->id,
            ]);

            $response = $this->actingAs($chief)->patch(route('assets.update', $asset), [
                'vessel_id' => $vessel->id,
                'code' => $asset->code,
                'name' => 'Attempted rename',
                'subsystem' => 'Propulsion',
                'location' => 'Engine room',
                'criticality' => 'medium',
                'service_status' => 'in_service',
            ]);

            $response->assertSessionHasErrors('has_running_hour_meter');
            $this->assertSame(
                'The running-hour meter cannot be removed while meter readings or running-hour/dual-trigger maintenance plans exist for this asset.',
                session('errors')->first('has_running_hour_meter'),
            );

            $asset->refresh();

            $this->assertTrue($asset->has_running_hour_meter);
            $this->assertSame('Metered asset with hour plan', $asset->name);
        }

        $this->assertSame(0, AuditEvent::query()->count());
    }

    public function test_meter_capability_can_be_removed_when_only_calendar_plans_exist(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $vessel = Vessel::factory()->create();
        $asset = Asset::factory()->create([
            'vessel_id' => $vessel->id,
            'code' => 'AST-953',
            'name' => 'Calendar-only metered asset',
            'subsystem' => 'Fire',
            'location' => 'Pump room',
            'criticality' => 'high',
            'service_status' => 'in_service',
            'has_running_hour_meter' => true,
        ]);
        MaintenancePlan::factory()->calendar()->create([
            'asset_id' => $asset->id,
        ]);

        $response = $this->actingAs($chief)->patch(route('assets.update', $asset), [
            'vessel_id' => $vessel->id,
            'code' => 'AST-953',
            'name' => 'Calendar-only metered asset',
            'subsystem' => 'Fire',
            'location' => 'Pump room',
            'criticality' => 'high',
            'service_status' => 'in_service',
        ]);

        $response->assertRedirect(route('assets.show', $asset));
        $response->assertSessionHasNoErrors();

        $asset->refresh();

        $this->assertFalse($asset->has_running_hour_meter);
        $this->assertSame(1, AuditEvent::query()->count());

        $event = AuditEvent::query()->sole();

        $this->assertSame('asset.updated', $event->action);
        $this->assertSame([
            'has_running_hour_meter' => ['from' => true, 'to' => false],
        ], $event->changes);
    }
}
