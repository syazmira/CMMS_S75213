<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Enums\WorkOrderState;
use App\Models\User;
use App\Models\WorkOrder;

class WorkOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, WorkOrder $workOrder): bool
    {
        if ($user->role === UserRole::Technician) {
            return $workOrder->assigned_to_id === $user->getKey();
        }

        return true;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::ChiefEngineer;
    }

    public function start(User $user, WorkOrder $workOrder): bool
    {
        return $this->work($user, $workOrder) && $workOrder->state === WorkOrderState::Open;
    }

    public function submit(User $user, WorkOrder $workOrder): bool
    {
        return $this->work($user, $workOrder) && $workOrder->state === WorkOrderState::InProgress;
    }

    public function returnToProgress(User $user, WorkOrder $workOrder): bool
    {
        return in_array($user->role, [UserRole::ChiefEngineer, UserRole::Supervisor], true)
            && $workOrder->state === WorkOrderState::Submitted;
    }

    public function assign(User $user, WorkOrder $workOrder): bool
    {
        return in_array($user->role, [UserRole::ChiefEngineer, UserRole::Supervisor], true)
            && in_array($workOrder->state, [WorkOrderState::Open, WorkOrderState::InProgress], true);
    }

    public function close(User $user, WorkOrder $workOrder): bool
    {
        return $user->role === UserRole::ChiefEngineer;
    }

    private function work(User $user, WorkOrder $workOrder): bool
    {
        return match ($user->role) {
            UserRole::ChiefEngineer => true,
            UserRole::Technician => $workOrder->assigned_to_id === $user->getKey(),
            UserRole::Supervisor, UserRole::Storekeeper, UserRole::Viewer => false,
        };
    }
}
