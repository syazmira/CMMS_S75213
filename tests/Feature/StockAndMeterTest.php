<?php

namespace Tests\Feature;

use App\Enums\SpareMovementType;
use App\Models\Asset;
use App\Models\MaintenancePlan;
use App\Models\MeterReading;
use App\Models\SpareItem;
use App\Models\User;
use App\Services\WorkOrderWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockAndMeterTest extends TestCase
{
    use RefreshDatabase;

    public function test_issuing_a_spare_deducts_stock_and_records_a_movement(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();
        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief);
        $spare = SpareItem::factory()->create(['quantity' => '10.00']);

        $this->actingAs($chief)
            ->post(route('spares.issue', $spare), [
                'work_order_id' => $workOrder->id,
                'quantity' => '3',
                'note' => 'Issued for scheduled service.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('7.00', $spare->refresh()->quantity);
        $this->assertSame(1, $spare->movements()->count());
        $this->assertSame('-3.00', $spare->movements()->first()->quantity_delta);
    }

    public function test_insufficient_stock_is_rejected_and_stock_is_unchanged(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();
        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief);
        $spare = SpareItem::factory()->create(['quantity' => '2.00']);

        $this->actingAs($chief)
            ->post(route('spares.issue', $spare), [
                'work_order_id' => $workOrder->id,
                'quantity' => '3',
            ])
            ->assertSessionHasErrors('spare');

        $this->assertSame('2.00', $spare->refresh()->quantity);
        $this->assertSame(0, $spare->movements()->count());
    }

    public function test_repeated_issue_with_the_same_idempotency_key_does_not_deduct_twice(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();
        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief);
        $spare = SpareItem::factory()->create(['quantity' => '10.00']);

        foreach ([1, 2] as $attempt) {
            $this->actingAs($chief)
                ->post(route('spares.issue', $spare), [
                    'work_order_id' => $workOrder->id,
                    'quantity' => '2',
                    'idempotency_key' => 'duplicate-submit-key',
                ])
                ->assertSessionHasNoErrors();
        }

        $this->assertSame('8.00', $spare->refresh()->quantity);
        $this->assertSame(1, $spare->movements()->count());
    }

    public function test_reusing_an_idempotency_key_for_a_different_issue_is_rejected(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();
        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief);
        $spare = SpareItem::factory()->create(['quantity' => '10.00']);

        $this->actingAs($chief)
            ->post(route('spares.issue', $spare), [
                'work_order_id' => $workOrder->id,
                'quantity' => '2',
                'idempotency_key' => 'reused-key',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($chief)
            ->post(route('spares.issue', $spare), [
                'work_order_id' => $workOrder->id,
                'quantity' => '3',
                'idempotency_key' => 'reused-key',
            ])
            ->assertSessionHasErrors('spare');

        $this->assertSame('8.00', $spare->refresh()->quantity);
        $this->assertSame(1, $spare->movements()->count());
    }

    public function test_receipt_increases_stock_and_records_a_positive_movement(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $spare = SpareItem::factory()->create(['quantity' => '4.00']);

        $this->actingAs($chief)
            ->post(route('spares.receive', $spare), [
                'quantity' => '6',
                'note' => 'Delivery from bonded store.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('10.00', $spare->refresh()->quantity);

        $movement = $spare->movements()->sole();
        $this->assertSame('6.00', $movement->quantity_delta);
        $this->assertSame(SpareMovementType::Receipt, $movement->movement_type);
    }

    public function test_correction_records_the_delta_and_explains_the_change(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $spare = SpareItem::factory()->create(['quantity' => '10.00']);

        $this->actingAs($chief)
            ->post(route('spares.correct', $spare), [
                'quantity' => '7',
                'reason' => 'Stock count correction after audit.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('7.00', $spare->refresh()->quantity);

        $movement = $spare->movements()->sole();
        $this->assertSame('-3.00', $movement->quantity_delta);
        $this->assertSame(SpareMovementType::Correction, $movement->movement_type);
    }

    public function test_correction_requires_a_reason_and_leaves_stock_unchanged(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $spare = SpareItem::factory()->create(['quantity' => '10.00']);

        $this->actingAs($chief)
            ->post(route('spares.correct', $spare), [
                'quantity' => '7',
                'reason' => '',
            ])
            ->assertSessionHasErrors('reason');

        $this->assertSame('10.00', $spare->refresh()->quantity);
        $this->assertSame(0, $spare->movements()->count());
    }

    public function test_viewer_cannot_issue_spares(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $viewer = User::factory()->viewer()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();
        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief);
        $spare = SpareItem::factory()->create(['quantity' => '10.00']);

        $this->actingAs($viewer)
            ->post(route('spares.issue', $spare), [
                'work_order_id' => $workOrder->id,
                'quantity' => '1',
            ])
            ->assertForbidden();

        $this->assertSame('10.00', $spare->refresh()->quantity);
        $this->assertSame(0, $spare->movements()->count());
    }

    public function test_technician_cannot_issue_spares_against_an_unassigned_work_order(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $technician = User::factory()->technician()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();
        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief);
        $spare = SpareItem::factory()->create(['quantity' => '10.00']);

        $this->actingAs($technician)
            ->post(route('spares.issue', $spare), [
                'work_order_id' => $workOrder->id,
                'quantity' => '1',
            ])
            ->assertForbidden();

        $this->assertSame('10.00', $spare->refresh()->quantity);
    }

    public function test_running_hour_decrease_is_rejected_for_technicians(): void
    {
        $technician = User::factory()->technician()->create();
        $asset = Asset::factory()->create();
        MeterReading::factory()->create([
            'asset_id' => $asset->id,
            'reading_hours' => '1000.00',
            'recorded_at' => now()->subDay(),
        ]);

        $this->actingAs($technician)
            ->post(route('meter-readings.store'), [
                'asset_id' => $asset->id,
                'reading_hours' => '990',
                'recorded_at' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertSessionHasErrors('reading_hours');

        $this->assertSame(1, $asset->meterReadings()->count());
    }

    public function test_chief_engineer_can_record_an_explained_decrease(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $asset = Asset::factory()->create();
        MeterReading::factory()->create([
            'asset_id' => $asset->id,
            'reading_hours' => '1000.00',
            'recorded_at' => now()->subDay(),
        ]);

        $this->actingAs($chief)
            ->post(route('meter-readings.store'), [
                'asset_id' => $asset->id,
                'reading_hours' => '990',
                'recorded_at' => now()->format('Y-m-d H:i:s'),
                'note' => 'Meter replaced and recalibrated.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, $asset->meterReadings()->count());
        $this->assertSame('990.00', $asset->refresh()->currentHours());
    }
}
