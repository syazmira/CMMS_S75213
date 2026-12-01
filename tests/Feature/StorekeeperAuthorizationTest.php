<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\MaintenancePlan;
use App\Models\SpareItem;
use App\Models\User;
use App\Services\WorkOrderWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StorekeeperAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_storekeeper_can_read_all_main_pages_but_not_the_audit_trail(): void
    {
        $storekeeper = User::factory()->storekeeper()->create();
        MaintenancePlan::factory()->calendar(30)->create();

        foreach (['dashboard', 'plans.index', 'assets.index', 'spares.index', 'work-orders.index', 'history.index', 'meter-readings.index'] as $route) {
            $this->actingAs($storekeeper)->get(route($route))->assertOk();
        }

        $this->actingAs($storekeeper)->get(route('audit.index'))->assertForbidden();
        $this->actingAs($storekeeper)->get(route('reports.audit'))->assertForbidden();
    }

    public function test_storekeeper_can_receive_stock(): void
    {
        $storekeeper = User::factory()->storekeeper()->create();
        $spare = SpareItem::factory()->create(['quantity' => 10]);

        $this->actingAs($storekeeper)
            ->post(route('spares.receive', $spare), ['quantity' => 5, 'note' => 'Stage 1 delivery'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame('15.00', $spare->refresh()->quantity);
        $this->assertSame(1, $spare->movements()->count());
        $this->assertTrue(AuditEvent::query()->where('action', 'spare_item.received')->where('actor_id', $storekeeper->id)->exists());
    }

    public function test_storekeeper_can_correct_stock_with_a_mandatory_reason(): void
    {
        $storekeeper = User::factory()->storekeeper()->create();
        $spare = SpareItem::factory()->create(['quantity' => 10]);

        $this->actingAs($storekeeper)
            ->post(route('spares.correct', $spare), ['quantity' => 12])
            ->assertSessionHasErrors('reason');

        $this->assertSame('10.00', $spare->refresh()->quantity);

        $this->actingAs($storekeeper)
            ->post(route('spares.correct', $spare), ['quantity' => 12, 'reason' => 'Cycle count adjustment'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame('12.00', $spare->refresh()->quantity);
        $this->assertTrue(AuditEvent::query()->where('action', 'spare_item.corrected')->where('actor_id', $storekeeper->id)->exists());
    }

    public function test_storekeeper_can_issue_spares_against_an_active_work_order_they_do_not_own(): void
    {
        $storekeeper = User::factory()->storekeeper()->create();
        $chief = User::factory()->chiefEngineer()->create();
        $technician = User::factory()->technician()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();
        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief, $technician);
        $spare = SpareItem::factory()->create(['quantity' => 10]);

        $this->actingAs($storekeeper)
            ->post(route('spares.issue', $spare), [
                'work_order_id' => $workOrder->getKey(),
                'quantity' => 2,
                'idempotency_key' => (string) Str::uuid(),
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame('8.00', $spare->refresh()->quantity);
        $this->assertSame(1, $spare->movements()->count());
        $this->assertTrue(AuditEvent::query()->where('action', 'spare_item.issued')->where('actor_id', $storekeeper->id)->exists());
    }

    public function test_storekeeper_cannot_touch_the_work_order_lifecycle(): void
    {
        $storekeeper = User::factory()->storekeeper()->create();
        $chief = User::factory()->chiefEngineer()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();
        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief);

        $this->actingAs($storekeeper)->post(route('work-orders.store'), ['maintenance_plan_id' => $plan->id])->assertForbidden();
        $this->actingAs($storekeeper)->post(route('work-orders.start', $workOrder))->assertForbidden();
        $this->actingAs($storekeeper)->post(route('work-orders.submit', $workOrder))->assertForbidden();
        $this->actingAs($storekeeper)->post(route('work-orders.return', $workOrder), ['reason' => 'Not acceptable.'])->assertForbidden();
        $this->actingAs($storekeeper)->post(route('work-orders.close', $workOrder))->assertForbidden();

        $this->assertSame('open', $workOrder->refresh()->state->value);
        $this->assertSame(1, $workOrder->histories()->count());
    }

    public function test_storekeeper_cannot_manage_plans_assets_or_meter_readings(): void
    {
        $storekeeper = User::factory()->storekeeper()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();

        $this->actingAs($storekeeper)->post(route('plans.store'), [])->assertForbidden();
        $this->actingAs($storekeeper)->patch(route('plans.update', $plan), [])->assertForbidden();
        $this->actingAs($storekeeper)->post(route('assets.store'), [])->assertForbidden();
        $this->actingAs($storekeeper)->post(route('meter-readings.store'), [])->assertForbidden();
    }

    public function test_technician_still_cannot_receive_or_correct_stock(): void
    {
        $technician = User::factory()->technician()->create();
        $spare = SpareItem::factory()->create(['quantity' => 10]);

        $this->actingAs($technician)->post(route('spares.receive', $spare), ['quantity' => 5])->assertForbidden();
        $this->actingAs($technician)
            ->post(route('spares.correct', $spare), ['quantity' => 12, 'reason' => 'Not allowed'])
            ->assertForbidden();

        $this->assertSame('10.00', $spare->refresh()->quantity);
    }

    public function test_viewer_still_cannot_receive_issue_or_correct_stock(): void
    {
        $viewer = User::factory()->viewer()->create();
        $chief = User::factory()->chiefEngineer()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();
        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief);
        $spare = SpareItem::factory()->create(['quantity' => 10]);

        $this->actingAs($viewer)->post(route('spares.receive', $spare), ['quantity' => 5])->assertForbidden();
        $this->actingAs($viewer)
            ->post(route('spares.correct', $spare), ['quantity' => 12, 'reason' => 'Not allowed'])
            ->assertForbidden();
        $this->actingAs($viewer)
            ->post(route('spares.issue', $spare), [
                'work_order_id' => $workOrder->getKey(),
                'quantity' => 1,
                'idempotency_key' => (string) Str::uuid(),
            ])
            ->assertForbidden();

        $this->assertSame('10.00', $spare->refresh()->quantity);
    }
}
