<?php

namespace Tests\Feature;

use App\Enums\DueStatus;
use App\Models\Asset;
use App\Models\MaintenancePlan;
use App\Models\User;
use App\Services\DashboardMetrics;
use App\Services\MaintenanceDueCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DueCalculationTest extends TestCase
{
    use RefreshDatabase;

    public function test_calendar_plan_boundaries_treat_equality_as_due(): void
    {
        $plan = MaintenancePlan::factory()->calendar(30)->create([
            'last_completed_on' => '2026-11-01',
        ]);

        $calculator = app(MaintenanceDueCalculator::class);

        $this->travelTo('2026-11-30 08:00:00');
        $this->assertSame(DueStatus::NotDue, $calculator->calculate($plan)->status);

        $this->travelTo('2026-12-01 08:00:00');
        $this->assertSame(DueStatus::Due, $calculator->calculate($plan)->status);

        $this->travelTo('2026-12-02 08:00:00');
        $this->assertSame(DueStatus::Overdue, $calculator->calculate($plan)->status);
    }

    public function test_running_hour_plan_boundaries_treat_equality_as_due(): void
    {
        $plan = MaintenancePlan::factory()->runningHours('250.00')->create([
            'last_completed_hours' => '1200.00',
        ]);

        $calculator = app(MaintenanceDueCalculator::class);

        $this->assertSame(DueStatus::NotDue, $calculator->calculate($plan, currentHours: '1449.00')->status);
        $this->assertSame(DueStatus::NotDue, $calculator->calculate($plan, currentHours: '1449.99')->status);
        $this->assertSame(DueStatus::Due, $calculator->calculate($plan, currentHours: '1450.00')->status);
        $this->assertSame(DueStatus::Overdue, $calculator->calculate($plan, currentHours: '1450.01')->status);
        $this->assertSame(DueStatus::Overdue, $calculator->calculate($plan, currentHours: '1451.00')->status);
    }

    public function test_dual_plan_is_due_when_either_trigger_is_reached(): void
    {
        $plan = MaintenancePlan::factory()->dual(30, '100.00')->create([
            'last_completed_on' => '2026-11-02',
            'last_completed_hours' => '100.00',
        ]);

        $calculator = app(MaintenanceDueCalculator::class);

        $this->travelTo('2026-12-01 08:00:00');

        $calendarOnly = $calculator->calculate($plan, currentHours: '199.00');
        $this->assertSame(DueStatus::NotDue, $calendarOnly->status);

        $hoursOnly = $calculator->calculate($plan, currentHours: '200.00');
        $this->assertSame(DueStatus::Due, $hoursOnly->status);
        $this->assertSame('Running hours', $hoursOnly->triggerLabel());

        $this->travelTo('2026-12-02 08:00:00');
        $calendarDue = $calculator->calculate($plan, currentHours: '199.00');
        $this->assertSame(DueStatus::Due, $calendarDue->status);
        $this->assertSame('Calendar', $calendarDue->triggerLabel());

        $this->travelTo('2026-12-03 08:00:00');
        $bothOverdue = $calculator->calculate($plan, currentHours: '201.00');
        $this->assertSame(DueStatus::Overdue, $bothOverdue->status);
        $this->assertSame('Calendar and running hours', $bothOverdue->triggerLabel());
    }

    public function test_dual_plan_is_counted_once_when_both_triggers_are_reached(): void
    {
        $plan = MaintenancePlan::factory()->dual(30, '100.00')->create([
            'last_completed_on' => '2026-01-01',
            'last_completed_hours' => '100.00',
        ]);

        $plan->asset->meterReadings()->create([
            'reading_hours' => '200.00',
            'recorded_at' => now(),
            'recorded_by_id' => User::factory()->create()->id,
        ]);

        $this->travelTo('2026-12-01 08:00:00');

        $summary = app(DashboardMetrics::class)->summary();

        $this->assertSame(1, $summary['total_plans']);
        $this->assertSame(1, $summary['overdue']);
        $this->assertCount(1, $summary['due_plans']);
    }

    public function test_missing_meter_reading_marks_running_hour_check_incomplete(): void
    {
        $plan = MaintenancePlan::factory()->runningHours('200.00')->create([
            'last_completed_hours' => '100.00',
        ]);

        $result = app(MaintenanceDueCalculator::class)->calculate($plan);

        $this->assertSame(DueStatus::Incomplete, $result->status);
        $this->assertTrue($result->hoursIncomplete);
        $this->assertStringContainsString('No running-hour reading', $result->reason());
    }

    public function test_dual_plan_activation_is_rejected_when_a_baseline_is_missing(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $asset = Asset::factory()->create();

        $this->actingAs($chief)
            ->post(route('plans.store'), [
                'asset_id' => $asset->id,
                'code' => 'PLN-TC08',
                'title' => 'Dual plan missing a baseline',
                'task_description' => 'Synthetic teaching scenario.',
                'trigger_type' => 'dual',
                'interval_days' => 30,
                'interval_hours' => '250',
                'last_completed_on' => '2026-10-01',
                'last_completed_hours' => '',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('last_completed_hours');

        $this->assertDatabaseMissing('maintenance_plans', ['code' => 'PLN-TC08']);
    }

    public function test_missing_calendar_baseline_marks_the_plan_incomplete(): void
    {
        $plan = MaintenancePlan::factory()->calendar(30)->make([
            'last_completed_on' => null,
        ]);

        $result = app(MaintenanceDueCalculator::class)->calculate($plan);

        $this->assertSame(DueStatus::Incomplete, $result->status);
        $this->assertTrue($result->calendarIncomplete);
        $this->assertStringContainsString('Calendar baseline is missing', $result->reason());
    }

    public function test_dual_plan_with_missing_calendar_baseline_still_reports_reached_hours(): void
    {
        $plan = MaintenancePlan::factory()->dual(30, '250.00')->make([
            'last_completed_on' => null,
            'last_completed_hours' => '1200.00',
        ]);

        $result = app(MaintenanceDueCalculator::class)->calculate($plan, currentHours: '1450.00');

        $this->assertSame(DueStatus::Due, $result->status);
        $this->assertTrue($result->calendarIncomplete);
        $this->assertTrue($result->hoursDue);
    }

    public function test_calendar_status_is_preserved_when_dual_plan_has_no_meter_reading(): void
    {
        $plan = MaintenancePlan::factory()->dual(30, '100.00')->create([
            'last_completed_on' => '2026-01-01',
            'last_completed_hours' => '100.00',
        ]);

        $this->travelTo('2026-12-01 08:00:00');

        $result = app(MaintenanceDueCalculator::class)->calculate($plan);

        $this->assertSame(DueStatus::Overdue, $result->status);
        $this->assertTrue($result->hoursIncomplete);
        $this->assertTrue($result->calendarOverdue);
    }
}
