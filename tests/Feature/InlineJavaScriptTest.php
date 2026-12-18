<?php

namespace Tests\Feature;

use App\Models\MaintenancePlan;
use App\Models\SpareItem;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class InlineJavaScriptTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withVite();
    }

    public function test_login_page_uses_vite_assets_without_inline_javascript(): void
    {
        $response = $this->get(route('login'))->assertOk();

        $this->assertCspFriendlyMarkup($response);
        $response->assertSee('name="email"', false)
            ->assertSee('name="password"', false);
    }

    public function test_active_pages_use_vite_assets_without_inline_javascript(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $technician = User::factory()->technician()->create();
        $plan = MaintenancePlan::factory()->dual()->create();
        SpareItem::factory()->create();
        $submittedWorkOrder = WorkOrder::factory()->submitted()->create([
            'maintenance_plan_id' => $plan->id,
            'assigned_to_id' => $technician->id,
        ]);

        $routes = [
            route('dashboard'),
            route('help.index'),
            route('assets.index'),
            route('assets.create'),
            route('plans.index'),
            route('plans.create'),
            route('plans.show', $plan),
            route('plans.edit', $plan),
            route('work-orders.index'),
            route('work-orders.show', $submittedWorkOrder),
            route('spares.index'),
            route('history.index'),
            route('audit.index'),
            route('meter-readings.index'),
        ];

        foreach ($routes as $url) {
            $response = $this->actingAs($chief)->get($url)->assertOk();

            $this->assertCspFriendlyMarkup($response);
        }
    }

    public function test_plan_form_keeps_trigger_panel_hooks_without_inline_script(): void
    {
        $chief = User::factory()->chiefEngineer()->create();

        $response = $this->actingAs($chief)->get(route('plans.create'))->assertOk();

        $response->assertSee('id="trigger_type"', false)
            ->assertSee('data-trigger-panel="calendar"', false)
            ->assertSee('data-trigger-panel="hours"', false)
            ->assertDontSee('<script>', false);
    }

    public function test_help_page_keeps_search_hooks_without_inline_script(): void
    {
        $viewer = User::factory()->viewer()->create();

        $response = $this->actingAs($viewer)->get(route('help.index'))->assertOk();

        $response->assertSee('id="help-search"', false)
            ->assertSee('id="help-no-results"', false)
            ->assertSee('data-help-section', false)
            ->assertSee('data-toc-for=', false)
            ->assertSee('data-help-keywords=', false)
            ->assertDontSee('<script>', false);
    }

    public function test_work_order_show_keeps_spare_and_confirm_hooks_without_inline_javascript(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $plan = MaintenancePlan::factory()->dual()->create();
        $spare = SpareItem::factory()->create(['quantity' => 10]);
        $workOrder = WorkOrder::factory()->submitted()->create(['maintenance_plan_id' => $plan->id]);

        $response = $this->actingAs($chief)->get(route('work-orders.show', $workOrder))->assertOk();

        $response->assertSee('id="issue-spare-form"', false)
            ->assertSee('id="spare_item_id"', false)
            ->assertSee('data-action="'.e(route('work-orders.spares.issue', [$workOrder, $spare])).'"', false)
            ->assertSee('data-confirm="Close this work order and advance the maintenance baseline?"', false)
            ->assertSee('action="'.e(route('work-orders.close', $workOrder)).'"', false)
            ->assertDontSee('onsubmit=', false)
            ->assertDontSee('<script>', false);
    }

    private function assertCspFriendlyMarkup(TestResponse $response): void
    {
        $html = $response->getContent();

        $this->assertMatchesRegularExpression(
            '/<script[^>]*type="module"[^>]*src="[^"]*\/build\/assets\/app-[^"]+\.js"/',
            $html,
            'Expected a Vite-managed module script asset.',
        );
        $this->assertMatchesRegularExpression(
            '/<link[^>]*rel="stylesheet"[^>]*href="[^"]*\/build\/assets\/app-[^"]+\.css"/',
            $html,
            'Expected a Vite-managed stylesheet asset.',
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<script(?![^>]*\bsrc=)[^>]*>/i',
            $html,
            'Active pages must not contain inline script blocks.',
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<style\b/i',
            $html,
            'Active pages must not contain inline style blocks.',
        );
        $this->assertDoesNotMatchRegularExpression(
            '/\son[a-z]+\s*=/i',
            $html,
            'Active pages must not contain inline event handlers.',
        );
        $this->assertDoesNotMatchRegularExpression(
            '/\sstyle\s*=/i',
            $html,
            'Active pages must not contain inline style attributes.',
        );
        $this->assertDoesNotMatchRegularExpression(
            '/javascript:/i',
            $html,
            'Active pages must not contain javascript: URLs.',
        );
    }
}
