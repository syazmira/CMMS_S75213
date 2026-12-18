<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\MaintenancePlan;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderHistory;
use App\Services\WorkOrderWorkflow;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkOrderCreationAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_chief_engineer_can_create_work_order_assigned_to_an_active_technician(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $technician = User::factory()->technician()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();

        $response = $this->actingAs($chief)->post(route('work-orders.store'), [
            'maintenance_plan_id' => $plan->getKey(),
            'assigned_to_id' => $technician->getKey(),
        ]);

        $workOrder = WorkOrder::query()->sole();

        $response->assertRedirect(route('work-orders.show', $workOrder));

        $this->assertSame($plan->getKey(), $workOrder->maintenance_plan_id);
        $this->assertSame($chief->getKey(), $workOrder->created_by_id);
        $this->assertSame($technician->getKey(), $workOrder->assigned_to_id);
        $this->assertSame('open', $workOrder->state->value);

        $this->assertSame(1, WorkOrderHistory::query()->count());
        $this->assertSame($chief->getKey(), $workOrder->histories()->sole()->actor_id);

        $this->assertSame(1, AuditEvent::query()->count());

        $event = AuditEvent::query()->sole();

        $this->assertSame('work_order.created', $event->action);
        $this->assertSame($chief->getKey(), $event->actor_id);
        $this->assertSame($workOrder->getMorphClass(), $event->auditable_type);
        $this->assertSame($workOrder->getKey(), $event->auditable_id);
        $this->assertSame([
            'state' => 'open',
            'assigned_to_id' => $technician->getKey(),
        ], $event->changes);
    }

    public function test_chief_engineer_can_create_an_unassigned_work_order(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();

        $response = $this->actingAs($chief)->post(route('work-orders.store'), [
            'maintenance_plan_id' => $plan->getKey(),
        ]);

        $workOrder = WorkOrder::query()->sole();

        $response->assertRedirect(route('work-orders.show', $workOrder));

        $this->assertNull($workOrder->assigned_to_id);
        $this->assertSame('open', $workOrder->state->value);
        $this->assertSame(1, WorkOrderHistory::query()->count());

        $event = AuditEvent::query()->sole();

        $this->assertSame('work_order.created', $event->action);
        $this->assertSame([
            'state' => 'open',
            'assigned_to_id' => null,
        ], $event->changes);
    }

    public function test_creation_rejects_an_inactive_technician_without_writing_records(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $inactiveTechnician = User::factory()->technician()->inactive()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();

        $response = $this->actingAs($chief)->post(route('work-orders.store'), [
            'maintenance_plan_id' => $plan->getKey(),
            'assigned_to_id' => $inactiveTechnician->getKey(),
        ]);

        $response->assertSessionHasErrors('assigned_to_id');
        $this->assertSame(
            'The selected assignee must be an active Technician.',
            session('errors')->first('assigned_to_id'),
        );

        $this->assertNoWorkOrderWrites();
    }

    public function test_creation_rejects_chief_engineer_and_other_unsuitable_assignees_without_writing_records(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();

        $unsuitableAssignees = [
            User::factory()->chiefEngineer()->create(),
            User::factory()->chiefEngineer()->inactive()->create(),
            User::factory()->viewer()->create(),
            User::factory()->storekeeper()->create(),
            User::factory()->supervisor()->create(),
        ];

        foreach ($unsuitableAssignees as $assignee) {
            $response = $this->actingAs($chief)->post(route('work-orders.store'), [
                'maintenance_plan_id' => $plan->getKey(),
                'assigned_to_id' => $assignee->getKey(),
            ]);

            $response->assertSessionHasErrors('assigned_to_id');
            $this->assertSame(
                'The selected assignee must be an active Technician.',
                session('errors')->first('assigned_to_id'),
            );
        }

        $this->assertNoWorkOrderWrites();
    }

    public function test_plan_creation_dropdown_lists_only_active_technicians(): void
    {
        $chief = User::factory()->chiefEngineer()->create(['name' => 'Signed In Chief']);
        $activeTechnician = User::factory()->technician()->create(['name' => 'Dropdown Active Technician']);
        $inactiveTechnician = User::factory()->technician()->inactive()->create(['name' => 'Dropdown Inactive Technician']);
        $otherChief = User::factory()->chiefEngineer()->create(['name' => 'Dropdown Chief Candidate']);
        $viewer = User::factory()->viewer()->create(['name' => 'Dropdown Viewer Candidate']);
        $storekeeper = User::factory()->storekeeper()->create(['name' => 'Dropdown Storekeeper Candidate']);
        $supervisor = User::factory()->supervisor()->create(['name' => 'Dropdown Supervisor Candidate']);
        $plan = MaintenancePlan::factory()->calendar(30)->create();

        $response = $this->actingAs($chief)->get(route('plans.show', $plan));

        $response->assertOk()
            ->assertSee('Create work order')
            ->assertSee($activeTechnician->name)
            ->assertDontSee($inactiveTechnician->name)
            ->assertDontSee($otherChief->name)
            ->assertDontSee($viewer->name)
            ->assertDontSee($storekeeper->name)
            ->assertDontSee($supervisor->name);
    }

    public function test_workflow_open_rejects_an_inactive_technician_without_writing_records(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $inactiveTechnician = User::factory()->technician()->inactive()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();

        try {
            app(WorkOrderWorkflow::class)->open($plan, $chief, $inactiveTechnician);
            $this->fail('Expected a DomainException for an inactive Technician.');
        } catch (DomainException $exception) {
            $this->assertSame('Inactive users cannot be assigned work orders.', $exception->getMessage());
        }

        $this->assertNoWorkOrderWrites();
    }

    public function test_workflow_open_rejects_non_technician_assignees_without_writing_records(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();

        $unsuitableAssignees = [
            User::factory()->chiefEngineer()->create(),
            User::factory()->chiefEngineer()->inactive()->create(),
            User::factory()->viewer()->create(),
            User::factory()->storekeeper()->create(),
            User::factory()->supervisor()->create(),
        ];

        foreach ($unsuitableAssignees as $assignee) {
            try {
                app(WorkOrderWorkflow::class)->open($plan, $chief, $assignee);
                $this->fail('Expected a DomainException for a non-Technician assignee.');
            } catch (DomainException $exception) {
                $this->assertSame('Work orders can only be assigned to a Technician.', $exception->getMessage());
            }
        }

        $this->assertNoWorkOrderWrites();
    }

    private function assertNoWorkOrderWrites(): void
    {
        $this->assertSame(0, WorkOrder::query()->count());
        $this->assertSame(0, WorkOrderHistory::query()->count());
        $this->assertSame(0, AuditEvent::query()->count());
    }
}
