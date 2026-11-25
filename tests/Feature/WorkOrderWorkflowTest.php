<?php

namespace Tests\Feature;

use App\Enums\DueStatus;
use App\Enums\WorkOrderState;
use App\Models\MaintenancePlan;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\MaintenanceDueCalculator;
use App\Services\WorkOrderWorkflow;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkOrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function plan(): MaintenancePlan
    {
        return MaintenancePlan::factory()->calendar(30)->create([
            'last_completed_on' => '2026-11-01',
        ]);
    }

    public function test_full_lifecycle_advances_baseline_from_actual_completion_values(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $technician = User::factory()->technician()->create();
        $plan = $this->plan();

        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief, $technician);

        $this->actingAs($technician)
            ->post(route('work-orders.start', $workOrder))
            ->assertSessionHasNoErrors();

        $this->assertSame(WorkOrderState::InProgress, $workOrder->refresh()->state);

        $this->actingAs($technician)
            ->post(route('work-orders.submit', $workOrder), [
                'completed_on' => '2026-11-20',
                'completion_evidence' => 'Fire pump tested at full pressure.',
            ])
            ->assertSessionHasNoErrors();

        $workOrder->refresh();
        $this->assertSame(WorkOrderState::Submitted, $workOrder->state);
        $this->assertCount(1, $workOrder->submissions);

        $this->actingAs($chief)
            ->post(route('work-orders.close', $workOrder))
            ->assertSessionHasNoErrors();

        $workOrder->refresh();
        $this->assertSame(WorkOrderState::Closed, $workOrder->state);
        $this->assertNotNull($workOrder->closed_at);
        $this->assertSame($chief->id, $workOrder->approved_by_id);
        $this->assertNotNull($workOrder->submissions()->first()->closed_at);

        $this->assertSame('2026-11-20', $plan->refresh()->last_completed_on->toDateString());
        $this->assertSame(4, $workOrder->histories()->count());
    }

    public function test_dual_plan_closure_advances_both_baselines_from_actual_completion_values(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $technician = User::factory()->technician()->create();
        $plan = MaintenancePlan::factory()->dual(30, '250.00')->create([
            'last_completed_on' => '2026-10-01',
            'last_completed_hours' => '1200.00',
        ]);

        $this->travelTo('2026-11-06 09:00:00');
        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief, $technician);
        app(WorkOrderWorkflow::class)->start($workOrder, $technician);

        app(WorkOrderWorkflow::class)->submit($workOrder, $technician, [
            'completed_on' => '2026-11-05',
            'completed_hours' => '1500.00',
            'completion_evidence' => 'Completed and tested at 1500 running hours.',
        ]);

        $this->assertSame('2026-10-01', $plan->refresh()->last_completed_on->toDateString());
        $this->assertSame('1200.00', $plan->last_completed_hours);

        $this->travelTo('2026-11-07 09:00:00');
        app(WorkOrderWorkflow::class)->close($workOrder, $chief);

        $plan->refresh();
        $this->assertSame('2026-11-05', $plan->last_completed_on->toDateString());
        $this->assertSame('1500.00', $plan->last_completed_hours);

        $result = app(MaintenanceDueCalculator::class)->calculate($plan, currentHours: '1500.00');
        $this->assertSame('2026-12-05', $result->calendarDueDate->toDateString());
        $this->assertSame('1750.00', $result->hoursDueAt);
    }

    public function test_running_hour_plan_closure_advances_only_the_hours_baseline(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $technician = User::factory()->technician()->create();
        $plan = MaintenancePlan::factory()->runningHours('250.00')->create([
            'last_completed_on' => null,
            'last_completed_hours' => '1200.00',
        ]);

        $this->travelTo('2026-11-06 09:00:00');
        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief, $technician);
        app(WorkOrderWorkflow::class)->start($workOrder, $technician);

        app(WorkOrderWorkflow::class)->submit($workOrder, $technician, [
            'completed_on' => '2026-11-05',
            'completed_hours' => '1500.00',
            'completion_evidence' => 'Completed at 1500 running hours.',
        ]);

        app(WorkOrderWorkflow::class)->close($workOrder, $chief);

        $plan->refresh();
        $this->assertNull($plan->last_completed_on);
        $this->assertSame('1500.00', $plan->last_completed_hours);

        $result = app(MaintenanceDueCalculator::class)->calculate($plan, currentHours: '1500.00');
        $this->assertSame('1750.00', $result->hoursDueAt);
        $this->assertSame(DueStatus::NotDue, $result->status);
    }

    public function test_direct_open_to_closed_transition_is_rejected_without_touching_the_baseline(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $plan = $this->plan();
        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief);

        $this->actingAs($chief)
            ->post(route('work-orders.close', $workOrder))
            ->assertSessionHasErrors('work_order');

        $this->assertSame(WorkOrderState::Open, $workOrder->refresh()->state);
        $this->assertSame('2026-11-01', $plan->refresh()->last_completed_on->toDateString());
        $this->assertNull($workOrder->closed_at);
    }

    public function test_repeated_closure_does_not_advance_the_baseline_twice(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $plan = $this->plan();
        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief, User::factory()->technician()->create());

        app(WorkOrderWorkflow::class)->start($workOrder, $chief);
        app(WorkOrderWorkflow::class)->submit($workOrder, $chief, [
            'completed_on' => '2026-11-20',
            'completion_evidence' => 'Completed and tested.',
        ]);
        app(WorkOrderWorkflow::class)->close($workOrder, $chief);

        $firstClosedAt = $workOrder->refresh()->closed_at;

        $this->actingAs($chief)
            ->post(route('work-orders.close', $workOrder))
            ->assertSessionHasErrors('work_order');

        $workOrder->refresh();
        $this->assertSame('2026-11-20', $plan->refresh()->last_completed_on->toDateString());
        $this->assertTrue($firstClosedAt->equalTo($workOrder->closed_at));
        $this->assertSame(1, $workOrder->submissions()->whereNotNull('closed_at')->count());
    }

    public function test_submission_without_evidence_is_rejected_and_leaves_state_unchanged(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $technician = User::factory()->technician()->create();
        $plan = $this->plan();
        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief, $technician);
        app(WorkOrderWorkflow::class)->start($workOrder, $technician);

        $this->actingAs($technician)
            ->post(route('work-orders.submit', $workOrder), [
                'completed_on' => '2026-11-20',
            ])
            ->assertSessionHasErrors('completion_evidence');

        $this->assertSame(WorkOrderState::InProgress, $workOrder->refresh()->state);
        $this->assertSame(0, $workOrder->submissions()->count());
    }

    public function test_return_requires_a_reason_and_preserves_the_previous_submission(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $technician = User::factory()->technician()->create();
        $plan = $this->plan();
        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief, $technician);
        app(WorkOrderWorkflow::class)->start($workOrder, $technician);
        app(WorkOrderWorkflow::class)->submit($workOrder, $technician, [
            'completed_on' => '2026-11-20',
            'completion_evidence' => 'Initial completion evidence.',
        ]);

        $this->actingAs($chief)
            ->post(route('work-orders.return', $workOrder), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->assertSame(WorkOrderState::Submitted, $workOrder->refresh()->state);

        $this->actingAs($chief)
            ->post(route('work-orders.return', $workOrder), ['reason' => 'Pressure reading was not attached.'])
            ->assertSessionHasNoErrors();

        $workOrder->refresh();
        $this->assertSame(WorkOrderState::InProgress, $workOrder->state);
        $this->assertCount(1, $workOrder->submissions);
        $this->assertNotNull($workOrder->submissions()->first()->returned_at);
        $this->assertSame('Pressure reading was not attached.', $workOrder->return_reason);

        app(WorkOrderWorkflow::class)->submit($workOrder, $technician, [
            'completed_on' => '2026-11-21',
            'completion_evidence' => 'Resubmitted with pressure reading.',
        ]);

        $this->assertCount(2, $workOrder->submissions()->get());
    }

    public function test_database_rejects_a_second_active_work_order_for_the_same_plan(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $plan = $this->plan();
        app(WorkOrderWorkflow::class)->open($plan, $chief);

        $this->expectException(QueryException::class);

        WorkOrder::create([
            'maintenance_plan_id' => $plan->id,
            'state' => WorkOrderState::Open,
            'created_by_id' => $chief->id,
        ]);
    }

    public function test_second_active_order_is_rejected_by_the_service_with_a_clear_message(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $plan = $this->plan();
        app(WorkOrderWorkflow::class)->open($plan, $chief);

        $this->actingAs($chief)
            ->post(route('work-orders.store'), [
                'maintenance_plan_id' => $plan->id,
            ])
            ->assertSessionHasErrors('work_order');

        $this->assertSame(1, $plan->workOrders()->active()->count());
    }

    public function test_viewer_and_unassigned_technician_cannot_change_work_orders(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $technician = User::factory()->technician()->create();
        $otherTechnician = User::factory()->technician()->create();
        $viewer = User::factory()->viewer()->create();
        $plan = $this->plan();
        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief, $technician);

        $this->actingAs($viewer)
            ->post(route('work-orders.start', $workOrder))
            ->assertForbidden();

        $this->actingAs($otherTechnician)
            ->post(route('work-orders.start', $workOrder))
            ->assertForbidden();

        $this->assertSame(WorkOrderState::Open, $workOrder->refresh()->state);

        app(WorkOrderWorkflow::class)->start($workOrder, $technician);
        app(WorkOrderWorkflow::class)->submit($workOrder, $technician, [
            'completed_on' => '2026-11-20',
            'completion_evidence' => 'Done.',
        ]);

        $this->actingAs($technician)
            ->post(route('work-orders.close', $workOrder))
            ->assertForbidden();
    }
}
