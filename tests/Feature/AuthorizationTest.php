<?php

namespace Tests\Feature;

use App\Models\MaintenancePlan;
use App\Models\SpareItem;
use App\Models\User;
use App\Services\WorkOrderWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_viewer_can_read_all_main_pages(): void
    {
        $viewer = User::factory()->viewer()->create();
        MaintenancePlan::factory()->calendar(30)->create();

        foreach (['dashboard', 'plans.index', 'assets.index', 'spares.index', 'work-orders.index', 'history.index', 'meter-readings.index'] as $route) {
            $this->actingAs($viewer)->get(route($route))->assertOk();
        }

        $this->actingAs($viewer)->get(route('audit.index'))->assertForbidden();
    }

    public function test_viewer_cannot_perform_any_write_action(): void
    {
        $viewer = User::factory()->viewer()->create();
        $chief = User::factory()->chiefEngineer()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();
        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief);
        $spare = SpareItem::factory()->create(['quantity' => 10]);

        $this->actingAs($viewer)->post(route('plans.store'), [])->assertForbidden();
        $this->actingAs($viewer)->post(route('assets.store'), [])->assertForbidden();
        $this->actingAs($viewer)->post(route('work-orders.store'), ['maintenance_plan_id' => $plan->id])->assertForbidden();
        $this->actingAs($viewer)->post(route('work-orders.start', $workOrder))->assertForbidden();
        $this->actingAs($viewer)->post(route('meter-readings.store'), [])->assertForbidden();
        $this->actingAs($viewer)->post(route('spares.receive', $spare), ['quantity' => 5])->assertForbidden();
        $this->actingAs($viewer)->post(route('spares.correct', $spare), ['quantity' => 5, 'reason' => 'Test correction'])->assertForbidden();

        $this->assertSame('10.00', $spare->refresh()->quantity);
        $this->assertSame(1, $workOrder->histories()->count());
    }

    public function test_technician_cannot_manage_plans_assets_or_close_work(): void
    {
        $technician = User::factory()->technician()->create();
        $chief = User::factory()->chiefEngineer()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();
        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief, $technician);

        $this->actingAs($technician)->post(route('plans.store'), [])->assertForbidden();
        $this->actingAs($technician)->post(route('assets.store'), [])->assertForbidden();
        $this->actingAs($technician)->post(route('work-orders.close', $workOrder))->assertForbidden();
        $this->actingAs($technician)->post(route('work-orders.return', $workOrder), ['reason' => 'Not acceptable.'])->assertForbidden();
    }

    public function test_unauthenticated_users_are_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('plans.index'))->assertRedirect(route('login'));
    }

    public function test_inactive_plan_cannot_receive_a_new_work_order(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create(['is_active' => false]);

        $this->actingAs($chief)
            ->post(route('work-orders.store'), ['maintenance_plan_id' => $plan->id])
            ->assertSessionHasErrors('maintenance_plan_id');
    }
}
