<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\SpareItem;
use App\Models\User;
use App\Models\WorkOrder;

class SpareItemPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, SpareItem $spareItem): bool
    {
        return true;
    }

    public function issue(User $user, SpareItem $spareItem, ?WorkOrder $workOrder = null): bool
    {
        if ($user->role === UserRole::Viewer) {
            return false;
        }

        if ($workOrder === null) {
            return $user->role === UserRole::ChiefEngineer;
        }

        if (! $workOrder->isActive()) {
            return false;
        }

        if (in_array($user->role, [UserRole::ChiefEngineer, UserRole::Storekeeper], true)) {
            return true;
        }

        return $user->role === UserRole::Technician && $workOrder->assigned_to_id === $user->getKey();
    }

    public function manage(User $user, ?SpareItem $spareItem = null): bool
    {
        return in_array($user->role, [UserRole::ChiefEngineer, UserRole::Storekeeper], true);
    }
}
