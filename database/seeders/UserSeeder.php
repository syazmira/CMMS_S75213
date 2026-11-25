<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make(env('CMMS_DEMO_PASSWORD', 'REDACTED'));

        $users = [
            ['name' => 'Chief Engineer', 'email' => 'chief@cmms.test', 'role' => UserRole::ChiefEngineer],
            ['name' => 'Deck Technician', 'email' => 'technician@cmms.test', 'role' => UserRole::Technician],
            ['name' => 'Ship Viewer', 'email' => 'viewer@cmms.test', 'role' => UserRole::Viewer],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['email' => $user['email']],
                [...$user, 'password' => $password],
            );
        }
    }
}
