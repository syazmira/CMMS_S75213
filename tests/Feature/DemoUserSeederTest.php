<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class DemoUserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeding_demo_users_requires_a_configured_demo_password(): void
    {
        config(['app.demo_password' => null]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('CMMS_DEMO_PASSWORD must be set');

        $this->seed(UserSeeder::class);
    }

    public function test_seeding_demo_users_uses_the_configured_password_and_creates_all_roles(): void
    {
        config(['app.demo_password' => 'phase-a-verification-password']);

        $this->seed(UserSeeder::class);

        $this->assertSame(5, User::query()->count());

        $chief = User::query()->where('email', 'chief@cmms.test')->sole();

        $this->assertSame(UserRole::ChiefEngineer, $chief->role);
        $this->assertTrue(Hash::check('phase-a-verification-password', $chief->password));
        $this->assertFalse(Hash::check('wrong-password', $chief->password));

        $storekeeper = User::query()->where('email', 'storekeeper@cmms.test')->sole();

        $this->assertSame(UserRole::Storekeeper, $storekeeper->role);
        $this->assertTrue(Hash::check('phase-a-verification-password', $storekeeper->password));

        $supervisor = User::query()->where('email', 'supervisor@cmms.test')->sole();

        $this->assertSame(UserRole::Supervisor, $supervisor->role);
        $this->assertTrue($supervisor->is_active);
        $this->assertTrue(Hash::check('phase-a-verification-password', $supervisor->password));
    }
}
