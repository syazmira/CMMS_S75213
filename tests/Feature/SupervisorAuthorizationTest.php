<?php

namespace Tests\Feature;

use App\Enums\WorkOrderState;
use App\Models\AuditEvent;
use App\Models\MaintenancePlan;
use App\Models\SpareItem;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\WorkOrderWorkflow;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupervisorAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_supervisor_can_assign_an_open_work_order_to_an_active_technician(): void
    {
        $supervisor = User::factory()->supervisor()->create();
        $chief = User::factory()->chiefEngineer()->create();
        $technician = User::factory()->technician()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();
        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief);

        $this->actingAs($supervisor)
            ->patch(route('work-orders.assign', $workOrder), ['assigned_to_id' => $technician->getKey()])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame($technician->getKey(), $workOrder->refresh()->assigned_to_id);
        $this->assertTrue(
            AuditEvent::query()
                ->where('action', 'work_order.assigned')
                ->where('actor_id', $supervisor->getKey())
                ->where('auditable_id', $workOrder->getKey())
                ->exists()
        );
    }

    public function test_supervisor_can_reassign_a_work_order_in_progress(): void
    {
        $supervisor = User::factory()->supervisor()->create();
        $chief = User::factory()->chiefEngineer()->create();
        $first = User::factory()->technician()->create();
        $second = User::factory()->technician()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();
        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief, $first);
        app(WorkOrderWorkflow::class)->start($workOrder, $first);

        $this->actingAs($supervisor)
            ->patch(route('work-orders.assign', $workOrder), ['assigned_to_id' => $second->getKey()])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame($second->getKey(), $workOrder->refresh()->assigned_to_id);
        $this->assertSame(WorkOrderState::InProgress, $workOrder->state);
    }

    public function test_supervisor_can_return_a_submitted_work_order_with_a_mandatory_reason(): void
    {
        $supervisor = User::factory()->supervisor()->create();
        $chief = User::factory()->chiefEngineer()->create();
        $technician = User::factory()->technician()->create();
        $workOrder = $this->submittedWorkOrder($chief, $technician);

        $this->actingAs($supervisor)
            ->post(route('work-orders.return', $workOrder), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->assertSame(WorkOrderState::Submitted, $workOrder->refresh()->state);

        $this->actingAs($supervisor)
            ->post(route('work-orders.return', $workOrder), ['reason' => 'Evidence does not match the plan.'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $workOrder->refresh();
        $this->assertSame(WorkOrderState::InProgress, $workOrder->state);
        $this->assertSame('Evidence does not match the plan.', $workOrder->return_reason);
        $this->assertTrue(
            AuditEvent::query()
                ->where('action', 'work_order.returned')
                ->where('actor_id', $supervisor->getKey())
                ->exists()
        );
    }

    public function test_assignment_rejects_users_who_are_not_technicians(): void
    {
        $supervisor = User::factory()->supervisor()->create();
        $chief = User::factory()->chiefEngineer()->create();
        $viewer = User::factory()->viewer()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();
        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief);

        $this->actingAs($supervisor)
            ->patch(route('work-orders.assign', $workOrder), ['assigned_to_id' => $viewer->getKey()])
            ->assertSessionHasErrors('assigned_to_id');

        $this->actingAs($supervisor)
            ->patch(route('work-orders.assign', $workOrder), ['assigned_to_id' => $chief->getKey()])
            ->assertSessionHasErrors('assigned_to_id');

        $this->actingAs($supervisor)
            ->patch(route('work-orders.assign', $workOrder), ['assigned_to_id' => $supervisor->getKey()])
            ->assertSessionHasErrors('assigned_to_id');

        $this->assertNull($workOrder->refresh()->assigned_to_id);
    }

    public function test_assignment_rejects_inactive_technicians(): void
    {
        $supervisor = User::factory()->supervisor()->create();
        $chief = User::factory()->chiefEngineer()->create();
        $inactive = User::factory()->technician()->inactive()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();
        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief);

        $this->actingAs($supervisor)
            ->patch(route('work-orders.assign', $workOrder), ['assigned_to_id' => $inactive->getKey()])
            ->assertSessionHasErrors('assigned_to_id');

        $this->assertNull($workOrder->refresh()->assigned_to_id);
        $this->assertFalse(
            AuditEvent::query()->where('action', 'work_order.assigned')->exists()
        );
    }

    public function test_assignment_rejects_unknown_users(): void
    {
        $supervisor = User::factory()->supervisor()->create();
        $chief = User::factory()->chiefEngineer()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();
        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief);

        $this->actingAs($supervisor)
            ->patch(route('work-orders.assign', $workOrder), ['assigned_to_id' => 999999])
            ->assertSessionHasErrors('assigned_to_id');
    }

    public function test_assignment_is_rejected_outside_open_and_in_progress_states(): void
    {
        $supervisor = User::factory()->supervisor()->create();
        $chief = User::factory()->chiefEngineer()->create();
        $technician = User::factory()->technician()->create();
        $submitted = $this->submittedWorkOrder($chief, $technician);

        $this->actingAs($supervisor)
            ->patch(route('work-orders.assign', $submitted), ['assigned_to_id' => $technician->getKey()])
            ->assertForbidden();

        $plan = MaintenancePlan::factory()->calendar(30)->create();
        $closed = app(WorkOrderWorkflow::class)->open($plan, $chief, $technician);
        app(WorkOrderWorkflow::class)->start($closed, $technician);
        app(WorkOrderWorkflow::class)->submit($closed, $technician, [
            'completed_on' => '2026-11-30',
            'completion_evidence' => 'Completed work with evidence.',
        ]);
        app(WorkOrderWorkflow::class)->close($closed, $chief);

        $this->actingAs($supervisor)
            ->patch(route('work-orders.assign', $closed), ['assigned_to_id' => $technician->getKey()])
            ->assertForbidden();

        $this->assertSame(WorkOrderState::Submitted, $submitted->refresh()->state);
        $this->assertSame(WorkOrderState::Closed, $closed->refresh()->state);
    }

    public function test_supervisor_cannot_close_a_work_order(): void
    {
        $supervisor = User::factory()->supervisor()->create();
        $chief = User::factory()->chiefEngineer()->create();
        $technician = User::factory()->technician()->create();
        $workOrder = $this->submittedWorkOrder($chief, $technician);

        $this->actingAs($supervisor)
            ->post(route('work-orders.close', $workOrder))
            ->assertForbidden();

        $this->assertSame(WorkOrderState::Submitted, $workOrder->refresh()->state);
        $this->assertNull($workOrder->approved_by_id);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Only the Chief Engineer can perform this action.');

        app(WorkOrderWorkflow::class)->close($workOrder, $supervisor);
    }

    public function test_supervisor_cannot_create_start_or_submit_work_orders(): void
    {
        $supervisor = User::factory()->supervisor()->create();
        $chief = User::factory()->chiefEngineer()->create();
        $technician = User::factory()->technician()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();
        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief, $technician);

        $this->actingAs($supervisor)->post(route('work-orders.store'), ['maintenance_plan_id' => $plan->getKey()])->assertForbidden();
        $this->actingAs($supervisor)->post(route('work-orders.start', $workOrder))->assertForbidden();
        $this->actingAs($supervisor)->post(route('work-orders.submit', $workOrder), [
            'completed_on' => '2026-11-30',
            'completion_evidence' => 'Evidence.',
        ])->assertForbidden();

        $this->assertSame(WorkOrderState::Open, $workOrder->refresh()->state);
    }

    public function test_supervisor_cannot_manage_plans_assets_stock_meter_readings_or_audit(): void
    {
        $supervisor = User::factory()->supervisor()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();
        $spare = SpareItem::factory()->create(['quantity' => 10]);

        $this->actingAs($supervisor)->post(route('plans.store'), [])->assertForbidden();
        $this->actingAs($supervisor)->patch(route('plans.update', $plan), [])->assertForbidden();
        $this->actingAs($supervisor)->post(route('assets.store'), [])->assertForbidden();
        $this->actingAs($supervisor)->post(route('spares.receive', $spare), ['quantity' => 5])->assertForbidden();
        $this->actingAs($supervisor)->post(route('spares.correct', $spare), ['quantity' => 12, 'reason' => 'No access'])->assertForbidden();
        $this->actingAs($supervisor)->post(route('meter-readings.store'), [])->assertForbidden();
        $this->actingAs($supervisor)->get(route('audit.index'))->assertForbidden();
        $this->actingAs($supervisor)->get(route('reports.audit'))->assertForbidden();

        $this->assertSame('10.00', $spare->refresh()->quantity);
    }

    public function test_existing_roles_are_denied_assignment_and_return(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $technician = User::factory()->technician()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();
        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief);

        foreach (['technician', 'viewer', 'storekeeper'] as $state) {
            $actor = User::factory()->{$state}()->create();

            $this->actingAs($actor)
                ->patch(route('work-orders.assign', $workOrder), ['assigned_to_id' => $technician->getKey()])
                ->assertForbidden();
        }

        $submitted = $this->submittedWorkOrder($chief, $technician);

        foreach (['viewer', 'storekeeper'] as $state) {
            $actor = User::factory()->{$state}()->create();

            $this->actingAs($actor)
                ->post(route('work-orders.return', $submitted), ['reason' => 'Not allowed.'])
                ->assertForbidden();
        }

        $this->assertNull($workOrder->refresh()->assigned_to_id);
        $this->assertSame(WorkOrderState::Submitted, $submitted->refresh()->state);
    }

    public function test_service_layer_rejects_unauthorised_assignment_actors(): void
    {
        $technician = User::factory()->technician()->create();
        $chief = User::factory()->chiefEngineer()->create();
        $target = User::factory()->technician()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();
        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief, $technician);

        try {
            app(WorkOrderWorkflow::class)->assign($workOrder, $technician, $target);
            $this->fail('Expected a DomainException for a technician actor.');
        } catch (DomainException $exception) {
            $this->assertStringContainsString('Chief Engineer or Maintenance Supervisor', $exception->getMessage());
        }

        $this->assertSame($technician->getKey(), $workOrder->refresh()->assigned_to_id);
    }

    public function test_supervisor_ui_hides_issue_return_close_and_meter_forms(): void
    {
        $supervisor = User::factory()->supervisor()->create();
        $chief = User::factory()->chiefEngineer()->create();
        $technician = User::factory()->technician()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();
        $open = app(WorkOrderWorkflow::class)->open($plan, $chief, $technician);
        $submitted = $this->submittedWorkOrder($chief, $technician);
        $spare = SpareItem::factory()->create();

        $this->actingAs($supervisor)
            ->get(route('work-orders.show', $open))
            ->assertOk()
            ->assertSee('Reassign to')
            ->assertDontSee('Issue a spare')
            ->assertDontSee('Start work');

        $this->actingAs($supervisor)
            ->get(route('work-orders.show', $submitted))
            ->assertOk()
            ->assertSee('Return to in progress')
            ->assertDontSee('Approve and close');

        $this->actingAs($supervisor)
            ->get(route('spares.show', $spare))
            ->assertOk()
            ->assertDontSee('Issue to a work order')
            ->assertDontSee('Record a receipt');

        $this->actingAs($supervisor)
            ->get(route('meter-readings.index'))
            ->assertOk()
            ->assertDontSee('Record a reading');
    }

    public function test_chief_retains_assignment_and_return_abilities(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $technician = User::factory()->technician()->create();
        $second = User::factory()->technician()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();
        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief, $technician);

        $this->actingAs($chief)
            ->patch(route('work-orders.assign', $workOrder), ['assigned_to_id' => $second->getKey()])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame($second->getKey(), $workOrder->refresh()->assigned_to_id);

        $submitted = $this->submittedWorkOrder($chief, $second);

        $this->actingAs($chief)
            ->post(route('work-orders.return', $submitted), ['reason' => 'Recheck the torque.'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame(WorkOrderState::InProgress, $submitted->refresh()->state);
    }

    private function submittedWorkOrder(User $chief, User $technician): WorkOrder
    {
        $plan = MaintenancePlan::factory()->calendar(30)->create();
        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief, $technician);
        app(WorkOrderWorkflow::class)->start($workOrder, $technician);
        app(WorkOrderWorkflow::class)->submit($workOrder, $technician, [
            'completed_on' => '2026-11-30',
            'completion_evidence' => 'Completed work with evidence.',
        ]);

        return $workOrder->refresh();
    }
}
