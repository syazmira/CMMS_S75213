<?php

namespace Tests\Feature;

use App\Models\MaintenancePlan;
use App\Models\User;
use App\Services\WorkOrderWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportingTest extends TestCase
{
    use RefreshDatabase;

    public function test_plan_csv_export_contains_due_information(): void
    {
        $viewer = User::factory()->viewer()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create([
            'code' => 'PLN-EXPORT',
            'last_completed_on' => '2026-01-01',
        ]);

        $this->travelTo('2026-12-01 08:00:00');

        $response = $this->actingAs($viewer)->get(route('reports.plans'));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();

        $this->assertStringContainsString('PLN-EXPORT', $csv);
        $this->assertStringContainsString('Overdue', $csv);
        $this->assertStringContainsString('Calendar', $csv);
    }

    public function test_work_order_and_history_exports_reflect_stored_records(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();
        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief);
        app(WorkOrderWorkflow::class)->start($workOrder, $chief);
        app(WorkOrderWorkflow::class)->submit($workOrder, $chief, [
            'completed_on' => '2026-11-20',
            'completion_evidence' => 'Exported evidence.',
        ]);
        app(WorkOrderWorkflow::class)->close($workOrder, $chief);

        $ordersCsv = $this->actingAs($chief)->get(route('reports.work-orders'))->streamedContent();
        $historyCsv = $this->actingAs($chief)->get(route('reports.history'))->streamedContent();
        $auditCsv = $this->actingAs($chief)->get(route('reports.audit'))->streamedContent();

        $this->assertStringContainsString('WO-'.$workOrder->id, $ordersCsv);
        $this->assertStringContainsString('Closed', $ordersCsv);
        $this->assertStringContainsString('Exported evidence.', $historyCsv);
        $this->assertStringContainsString('work_order.closed', $auditCsv);
        $this->assertStringContainsString('maintenance_plan.baseline_advanced', $auditCsv);
    }

    public function test_dashboard_reconciles_with_the_seeded_plan_state(): void
    {
        $chief = User::factory()->chiefEngineer()->create();

        MaintenancePlan::factory()->calendar(30)->create([
            'code' => 'PLN-OVERDUE',
            'last_completed_on' => '2026-01-01',
        ]);
        MaintenancePlan::factory()->calendar(30)->create([
            'code' => 'PLN-FUTURE',
            'last_completed_on' => '2026-11-30',
        ]);

        $this->travelTo('2026-12-01 08:00:00');

        $this->actingAs($chief)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('PLN-OVERDUE')
            ->assertDontSee('PLN-FUTURE');
    }

    public function test_viewer_cannot_download_the_audit_export(): void
    {
        $viewer = User::factory()->viewer()->create();

        $this->actingAs($viewer)->get(route('reports.audit'))->assertForbidden();
    }
}
