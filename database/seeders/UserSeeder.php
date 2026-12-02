<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $password = (string) config('app.demo_password');

        if ($password === '') {
            throw new RuntimeException(
                'CMMS_DEMO_PASSWORD must be set before seeding the demonstration accounts.'
            );
        }

        $passwordHash = Hash::make($password);

        $users = [
            ['name' => 'Chief Engineer', 'email' => 'chief@cmms.test', 'role' => UserRole::ChiefEngineer],
            ['name' => 'Deck Technician', 'email' => 'technician@cmms.test', 'role' => UserRole::Technician],
            ['name' => 'Ship Viewer', 'email' => 'viewer@cmms.test', 'role' => UserRole::Viewer],
            ['name' => 'Storekeeper', 'email' => 'storekeeper@cmms.test', 'role' => UserRole::Storekeeper],
            ['name' => 'Maintenance Supervisor', 'email' => 'supervisor@cmms.test', 'role' => UserRole::Supervisor],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['email' => $user['email']],
                [...$user, 'password' => $passwordHash],
            );
        }
    }
}
