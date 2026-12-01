<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class MeterReadingPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, [UserRole::ChiefEngineer, UserRole::Technician], true);
    }
}
