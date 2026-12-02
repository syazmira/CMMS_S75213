<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class HelpPageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: UserRole}>
     */
    public static function allRoles(): array
    {
        return [
            'chief engineer' => [UserRole::ChiefEngineer],
            'technician' => [UserRole::Technician],
            'viewer' => [UserRole::Viewer],
            'storekeeper' => [UserRole::Storekeeper],
            'maintenance supervisor' => [UserRole::Supervisor],
        ];
    }

    public function test_help_page_is_accessible_to_all_five_roles(): void
    {
        foreach (self::allRoles() as [$role]) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('help.index'))
                ->assertOk()
                ->assertSee('Help & User Guide')
                ->assertSee('Help');
        }
    }

    public function test_help_page_contains_all_nine_topics_for_every_role(): void
    {
        $topics = [
            'A. Getting Started',
            'B. Asset Management',
            'C. Maintenance Plans',
            'D. Work Orders',
            'E. Spare Parts',
            'F. Meter Readings',
            'G. Reports and History',
            'H. User Roles and Permissions',
            'I. Troubleshooting',
        ];

        foreach (self::allRoles() as [$role]) {
            $user = User::factory()->create(['role' => $role]);
            $response = $this->actingAs($user)->get(route('help.index'));

            $response->assertOk();

            foreach ($topics as $topic) {
                $response->assertSee($topic);
            }
        }
    }

    public function test_unauthenticated_users_are_redirected_to_login(): void
    {
        $this->get('/help')->assertRedirect(route('login'));
    }

    public function test_help_route_is_get_only(): void
    {
        $methods = Route::getRoutes()->getByName('help.index')->methods();

        $this->assertSame(['GET', 'HEAD'], $methods);
    }

    public function test_help_page_hides_nothing_from_the_read_only_viewer(): void
    {
        $viewer = User::factory()->viewer()->create();

        $this->actingAs($viewer)
            ->get(route('help.index'))
            ->assertOk()
            ->assertSee('Chief Engineer')
            ->assertSee('Technician')
            ->assertSee('Storekeeper')
            ->assertSee('Maintenance Supervisor')
            ->assertSee('Permission denied (403 Forbidden)')
            ->assertSee('Exporting CSV reports')
            ->assertDontSee('data-help-highlight');
    }

    public function test_help_page_role_badge_reflects_the_signed_in_user(): void
    {
        foreach (UserRole::cases() as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('help.index'))
                ->assertOk()
                ->assertSee('You are signed in as '.$role->label());
        }
    }

    public function test_help_page_highlights_actions_the_current_role_may_perform(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $supervisor = User::factory()->supervisor()->create();
        $viewer = User::factory()->viewer()->create();

        $chiefResponse = $this->actingAs($chief)->get(route('help.index'));
        $chiefResponse->assertOk()->assertSee('data-help-highlight');
        $this->assertGreaterThanOrEqual(6, substr_count($chiefResponse->getContent(), 'data-help-highlight'));

        $supervisorResponse = $this->actingAs($supervisor)->get(route('help.index'));
        $supervisorResponse->assertOk()->assertSee('data-help-highlight');
        $this->assertGreaterThanOrEqual(
            2,
            substr_count($supervisorResponse->getContent(), 'data-help-highlight'),
            'Supervisor should be highlighted for assign and return steps.',
        );

        $this->actingAs($viewer)
            ->get(route('help.index'))
            ->assertOk()
            ->assertDontSee('data-help-highlight');
    }

    public function test_help_page_is_read_only_and_writes_nothing(): void
    {
        $chief = User::factory()->chiefEngineer()->create();

        $auditBefore = (int) DB::table('audit_events')->count();
        $ordersBefore = (int) DB::table('work_orders')->count();

        $this->actingAs($chief)->get(route('help.index'))->assertOk();

        $this->assertSame($auditBefore, (int) DB::table('audit_events')->count());
        $this->assertSame($ordersBefore, (int) DB::table('work_orders')->count());
    }

    public function test_help_page_does_not_leak_secrets(): void
    {
        $user = User::factory()->viewer()->create();
        $response = $this->actingAs($user)->get(route('help.index'));

        $response->assertOk()->assertDontSee((string) config('app.key'));

        $dbPassword = (string) config('database.connections.pgsql.password');

        if ($dbPassword !== '') {
            $response->assertDontSee($dbPassword);
        }

        $demoPassword = (string) env('CMMS_DEMO_PASSWORD');

        if ($demoPassword !== '') {
            $response->assertDontSee($demoPassword);
        }
    }

    public function test_help_link_appears_in_navigation_for_every_role(): void
    {
        foreach (self::allRoles() as [$role]) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('dashboard'))
                ->assertOk()
                ->assertSee(route('help.index'), false);
        }
    }
}
