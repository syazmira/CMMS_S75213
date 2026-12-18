<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\WorkOrderState;
use App\Models\AuditEvent;
use App\Models\MaintenancePlan;
use App\Models\SpareItem;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderHistory;
use App\Services\WorkOrderWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class InactiveAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_inactive_users_of_all_roles_cannot_log_in(): void
    {
        foreach (UserRole::cases() as $role) {
            $email = 'inactive-'.$role->value.'@example.com';
            $rateLimitKey = 'login:'.$email.'|127.0.0.1';
            RateLimiter::clear($rateLimitKey);

            User::factory()->create([
                'role' => $role,
                'email' => $email,
                'password' => 'secret-password',
                'is_active' => false,
            ]);

            $this->post(route('login.store'), [
                'email' => $email,
                'password' => 'secret-password',
            ])->assertSessionHasErrors('email');

            $this->assertSame(
                'The provided credentials do not match our records.',
                session('errors')->first('email'),
            );
            $this->assertGuest();

            RateLimiter::clear($rateLimitKey);
        }
    }

    public function test_active_users_of_all_roles_can_still_log_in_and_access_the_dashboard(): void
    {
        foreach (UserRole::cases() as $role) {
            $email = 'active-'.$role->value.'@example.com';
            $user = User::factory()->create([
                'role' => $role,
                'email' => $email,
                'password' => 'secret-password',
                'is_active' => true,
            ]);

            $this->post(route('login.store'), [
                'email' => $email,
                'password' => 'secret-password',
            ])->assertRedirect(route('dashboard'));

            $this->assertAuthenticatedAs($user);
            $this->get(route('dashboard'))->assertOk();

            $this->post(route('logout'))->assertRedirect(route('login'));
            $this->assertGuest();
            $this->app['auth']->forgetGuards();
        }
    }

    public function test_inactive_login_attempts_use_generic_error_and_are_rate_limited(): void
    {
        $email = 'rate-limited-inactive@example.com';
        $rateLimitKey = 'login:'.$email.'|127.0.0.1';
        RateLimiter::clear($rateLimitKey);

        User::factory()->technician()->create([
            'email' => $email,
            'password' => 'secret-password',
            'is_active' => false,
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('login.store'), [
                'email' => $email,
                'password' => 'secret-password',
            ])->assertSessionHasErrors('email');

            $this->assertSame(
                'The provided credentials do not match our records.',
                session('errors')->first('email'),
            );
            $this->assertGuest();
        }

        $this->post(route('login.store'), [
            'email' => $email,
            'password' => 'secret-password',
        ])->assertSessionHasErrors('email');

        $this->assertStringContainsString(
            'Too many login attempts',
            session('errors')->first('email'),
        );
        $this->assertGuest();

        RateLimiter::clear($rateLimitKey);
    }

    public function test_existing_session_is_terminated_when_account_becomes_inactive(): void
    {
        $user = User::factory()->chiefEngineer()->create([
            'password' => 'secret-password',
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'secret-password',
        ])->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))->assertOk();
        $tokenBefore = session()->token();

        $user->update(['is_active' => false]);
        $this->app['auth']->forgetGuards();

        $this->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertSame(
            'The provided credentials do not match our records.',
            session('errors')->first('email'),
        );
        $this->assertGuest();
        $this->assertNotSame($tokenBefore, session()->token());
    }

    public function test_remember_me_cookie_cannot_restore_inactive_account(): void
    {
        $user = User::factory()->technician()->create([
            'password' => 'secret-password',
            'is_active' => false,
        ]);

        $rememberToken = 'remember-token-for-inactive-user';
        $user->forceFill(['remember_token' => $rememberToken])->save();

        $guard = Auth::guard('web');
        $cookieName = $guard->getRecallerName();
        $cookieValue = $user->getKey().'|'.$rememberToken.'|'.$guard->hashPasswordForCookie($user->getAuthPassword());

        $this->withCookie($cookieName, $cookieValue)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email')
            ->assertCookieExpired($cookieName);

        $this->assertSame(
            'The provided credentials do not match our records.',
            session('errors')->first('email'),
        );
        $this->assertGuest();
        $this->assertNotSame($rememberToken, $user->refresh()->remember_token);
    }

    public function test_inactive_chief_cannot_create_work_order_or_write_records(): void
    {
        $chief = User::factory()->chiefEngineer()->inactive()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();

        $this->actingAs($chief)
            ->post(route('work-orders.store'), [
                'maintenance_plan_id' => $plan->getKey(),
            ])
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertSame(0, WorkOrder::query()->count());
        $this->assertSame(0, WorkOrderHistory::query()->count());
        $this->assertSame(0, AuditEvent::query()->count());
    }

    public function test_inactive_supervisor_cannot_assign_work_order(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $activeTechnician = User::factory()->technician()->create();
        $inactiveSupervisor = User::factory()->supervisor()->inactive()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();
        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief);
        $auditCount = AuditEvent::query()->count();

        $this->actingAs($inactiveSupervisor)
            ->patch(route('work-orders.assign', $workOrder), [
                'assigned_to_id' => $activeTechnician->getKey(),
            ])
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertNull($workOrder->refresh()->assigned_to_id);
        $this->assertSame($auditCount, AuditEvent::query()->count());
        $this->assertFalse(
            AuditEvent::query()->where('action', 'work_order.assigned')->exists()
        );
    }

    public function test_inactive_technician_cannot_start_assigned_work_order(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $technician = User::factory()->technician()->create();
        $plan = MaintenancePlan::factory()->calendar(30)->create();
        $workOrder = app(WorkOrderWorkflow::class)->open($plan, $chief, $technician);

        $technician->update(['is_active' => false]);
        $technician->refresh();
        $historyCount = WorkOrderHistory::query()->count();
        $auditCount = AuditEvent::query()->count();

        $this->actingAs($technician)
            ->post(route('work-orders.start', $workOrder))
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertSame(WorkOrderState::Open, $workOrder->refresh()->state);
        $this->assertSame($historyCount, WorkOrderHistory::query()->count());
        $this->assertSame($auditCount, AuditEvent::query()->count());
    }

    public function test_inactive_storekeeper_cannot_receive_stock(): void
    {
        $inactiveStorekeeper = User::factory()->storekeeper()->inactive()->create();
        $spare = SpareItem::factory()->create(['quantity' => '10.00']);

        $this->actingAs($inactiveStorekeeper)
            ->post(route('spares.receive', $spare), [
                'quantity' => '6',
                'note' => 'Delivery from bonded store.',
            ])
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertSame('10.00', $spare->refresh()->quantity);
        $this->assertSame(0, $spare->movements()->count());
        $this->assertSame(0, AuditEvent::query()->count());
    }

    public function test_inactive_viewer_cannot_access_protected_pages(): void
    {
        $inactiveViewer = User::factory()->viewer()->inactive()->create();

        foreach ([
            'dashboard',
            'assets.index',
            'plans.index',
            'work-orders.index',
            'spares.index',
            'meter-readings.index',
            'history.index',
            'help.index',
        ] as $routeName) {
            $this->actingAs($inactiveViewer)
                ->get(route($routeName))
                ->assertRedirect(route('login'));

            $this->assertGuest();
        }
    }
}
