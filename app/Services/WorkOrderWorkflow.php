<?php

namespace App\Services;

use App\Enums\TriggerType;
use App\Enums\UserRole;
use App\Enums\WorkOrderState;
use App\Models\MaintenancePlan;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderSubmission;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

final class WorkOrderWorkflow
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function open(MaintenancePlan $plan, User $creator, ?User $assignee = null): WorkOrder
    {
        if ($creator->role !== UserRole::ChiefEngineer) {
            throw new DomainException('Only the Chief Engineer can create work orders.');
        }

        if (! $plan->is_active) {
            throw new DomainException('This maintenance plan is inactive.');
        }

        try {
            $workOrder = DB::transaction(function () use ($plan, $creator, $assignee): WorkOrder {
                MaintenancePlan::query()->whereKey($plan->getKey())->lockForUpdate()->firstOrFail();

                if ($plan->workOrders()->active()->exists()) {
                    throw new DomainException('This plan already has an active work order.');
                }

                $target = null;

                if ($assignee !== null) {
                    $target = User::query()->whereKey($assignee->getKey())->lockForUpdate()->firstOrFail();

                    if ($target->role !== UserRole::Technician) {
                        throw new DomainException('Work orders can only be assigned to a Technician.');
                    }

                    if (! $target->is_active) {
                        throw new DomainException('Inactive users cannot be assigned work orders.');
                    }
                }

                $workOrder = WorkOrder::create([
                    'maintenance_plan_id' => $plan->getKey(),
                    'state' => WorkOrderState::Open,
                    'assigned_to_id' => $target?->getKey(),
                    'created_by_id' => $creator->getKey(),
                ]);

                $this->recordHistory($workOrder, null, WorkOrderState::Open, $creator);

                $this->auditLogger->log($creator, 'work_order.created', $workOrder, null, [
                    'state' => WorkOrderState::Open->value,
                    'assigned_to_id' => $target?->getKey(),
                ]);

                return $workOrder;
            });
        } catch (QueryException $exception) {
            if ($this->isUniqueViolation($exception)) {
                throw new DomainException('This plan already has an active work order.', previous: $exception);
            }

            throw $exception;
        }

        return $workOrder;
    }

    public function assign(WorkOrder $workOrder, User $actor, User $assignee): WorkOrder
    {
        return DB::transaction(function () use ($workOrder, $actor, $assignee): WorkOrder {
            $locked = $this->lock($workOrder);
            $target = User::query()->whereKey($assignee->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($actor->role, [UserRole::ChiefEngineer, UserRole::Supervisor], true)) {
                throw new DomainException('Only the Chief Engineer or Maintenance Supervisor can assign work orders.');
            }

            if (! in_array($locked->state, [WorkOrderState::Open, WorkOrderState::InProgress], true)) {
                throw new DomainException('Work orders can only be assigned while open or in progress.');
            }

            if ($target->role !== UserRole::Technician) {
                throw new DomainException('Work orders can only be assigned to a Technician.');
            }

            if (! $target->is_active) {
                throw new DomainException('Inactive users cannot be assigned work orders.');
            }

            $previousAssigneeId = $locked->assigned_to_id;
            $locked->update(['assigned_to_id' => $target->getKey()]);

            $this->auditLogger->log($actor, 'work_order.assigned', $locked, null, [
                'assigned_to_id' => $target->getKey(),
                'previous_assigned_to_id' => $previousAssigneeId,
            ]);

            return $locked->refresh();
        });
    }

    public function start(WorkOrder $workOrder, User $actor, ?string $reason = null): WorkOrder
    {
        return DB::transaction(function () use ($workOrder, $actor, $reason): WorkOrder {
            $locked = $this->lock($workOrder);

            $this->ensureState($locked, WorkOrderState::Open, 'Only open work orders can be started.');
            $this->ensureCanWork($locked, $actor);

            $locked->update([
                'state' => WorkOrderState::InProgress,
                'started_at' => now(),
                'started_by_id' => $actor->getKey(),
            ]);

            $this->recordHistory($locked, WorkOrderState::Open, WorkOrderState::InProgress, $actor, $reason);
            $this->auditLogger->log($actor, 'work_order.started', $locked, $reason);

            return $locked->refresh();
        });
    }

    /**
     * @param  array{completed_on: string, completed_hours?: string|null, completion_evidence: string}  $data
     */
    public function submit(WorkOrder $workOrder, User $actor, array $data): WorkOrder
    {
        return DB::transaction(function () use ($workOrder, $actor, $data): WorkOrder {
            $locked = $this->lock($workOrder);

            $this->ensureState($locked, WorkOrderState::InProgress, 'Only work orders in progress can be submitted.');
            $this->ensureCanWork($locked, $actor);

            if ($locked->maintenancePlan->trigger_type->usesRunningHours() && blank($data['completed_hours'] ?? null)) {
                throw new DomainException('Running hours at completion are required for this plan.');
            }

            $locked->update([
                'state' => WorkOrderState::Submitted,
                'submitted_at' => now(),
                'submitted_by_id' => $actor->getKey(),
                'completed_on' => $data['completed_on'],
                'completed_hours' => $data['completed_hours'] ?? null,
                'completion_evidence' => $data['completion_evidence'],
                'returned_at' => null,
                'return_reason' => null,
            ]);

            WorkOrderSubmission::create([
                'work_order_id' => $locked->getKey(),
                'submitted_by_id' => $actor->getKey(),
                'submitted_at' => now(),
                'completed_on' => $data['completed_on'],
                'completed_hours' => $data['completed_hours'] ?? null,
                'completion_evidence' => $data['completion_evidence'],
            ]);

            $this->recordHistory($locked, WorkOrderState::InProgress, WorkOrderState::Submitted, $actor, null, [
                'completed_on' => $data['completed_on'],
                'completed_hours' => $data['completed_hours'] ?? null,
            ]);
            $this->auditLogger->log($actor, 'work_order.submitted', $locked);

            return $locked->refresh();
        });
    }

    public function returnToProgress(WorkOrder $workOrder, User $actor, string $reason): WorkOrder
    {
        return DB::transaction(function () use ($workOrder, $actor, $reason): WorkOrder {
            $locked = $this->lock($workOrder);

            $this->ensureCanReturn($actor);
            $this->ensureState($locked, WorkOrderState::Submitted, 'Only submitted work orders can be returned.');

            $reason = trim($reason);

            if ($reason === '') {
                throw new DomainException('A return reason is required.');
            }

            $locked->update([
                'state' => WorkOrderState::InProgress,
                'returned_at' => now(),
                'return_reason' => $reason,
                'submitted_at' => null,
                'submitted_by_id' => null,
            ]);

            $locked->submissions()->whereNull('returned_at')->latest('id')->first()?->update([
                'returned_at' => now(),
                'return_reason' => $reason,
            ]);

            $this->recordHistory($locked, WorkOrderState::Submitted, WorkOrderState::InProgress, $actor, $reason);
            $this->auditLogger->log($actor, 'work_order.returned', $locked, $reason);

            return $locked->refresh();
        });
    }

    public function close(WorkOrder $workOrder, User $actor): WorkOrder
    {
        return DB::transaction(function () use ($workOrder, $actor): WorkOrder {
            $locked = $this->lock($workOrder);

            $this->ensureChiefEngineer($actor);

            if ($locked->state === WorkOrderState::Closed) {
                throw new DomainException('This work order is already closed.');
            }

            $this->ensureState($locked, WorkOrderState::Submitted, 'Only submitted work orders can be closed.');

            if ($locked->completed_on === null || blank($locked->completion_evidence)) {
                throw new DomainException('Completion date and evidence are required before closure.');
            }

            if ($locked->maintenancePlan->trigger_type->usesRunningHours() && blank($locked->completed_hours)) {
                throw new DomainException('Running hours at completion are required for this plan.');
            }

            $completedOn = $locked->completed_on->toDateString();
            $completedHours = $locked->completed_hours;

            $plan = MaintenancePlan::query()->whereKey($locked->maintenance_plan_id)->lockForUpdate()->firstOrFail();

            $locked->update([
                'state' => WorkOrderState::Closed,
                'closed_at' => now(),
                'approved_by_id' => $actor->getKey(),
            ]);

            $baseline = ['last_completed_on' => $plan->last_completed_on?->toDateString(), 'last_completed_hours' => $plan->last_completed_hours];

            $planBaseline = match ($plan->trigger_type) {
                TriggerType::Calendar => ['last_completed_on' => $completedOn],
                TriggerType::RunningHours => ['last_completed_hours' => $completedHours],
                TriggerType::Dual => [
                    'last_completed_on' => $completedOn,
                    'last_completed_hours' => $completedHours,
                ],
            };

            $plan->update($planBaseline);

            $locked->submissions()->whereNull('closed_at')->latest('id')->first()?->update([
                'closed_at' => now(),
            ]);

            $this->recordHistory($locked, WorkOrderState::Submitted, WorkOrderState::Closed, $actor, null, [
                'completed_on' => $completedOn,
                'completed_hours' => $completedHours,
                'plan_baseline_before' => $baseline,
                'plan_baseline_after' => $planBaseline,
            ]);
            $this->auditLogger->log($actor, 'work_order.closed', $locked, null, [
                'completed_on' => $completedOn,
                'completed_hours' => $completedHours,
            ]);
            $this->auditLogger->log($actor, 'maintenance_plan.baseline_advanced', $plan, null, $planBaseline);

            return $locked->refresh();
        });
    }

    private function lock(WorkOrder $workOrder): WorkOrder
    {
        return WorkOrder::query()->whereKey($workOrder->getKey())->lockForUpdate()->firstOrFail();
    }

    private function ensureState(WorkOrder $workOrder, WorkOrderState $expected, string $message): void
    {
        if ($workOrder->state !== $expected) {
            throw new DomainException($message);
        }
    }

    private function ensureChiefEngineer(User $actor): void
    {
        if ($actor->role !== UserRole::ChiefEngineer) {
            throw new DomainException('Only the Chief Engineer can perform this action.');
        }
    }

    private function ensureCanReturn(User $actor): void
    {
        if (! in_array($actor->role, [UserRole::ChiefEngineer, UserRole::Supervisor], true)) {
            throw new DomainException('Only the Chief Engineer or Maintenance Supervisor can return work orders.');
        }
    }

    private function ensureCanWork(WorkOrder $workOrder, User $actor): void
    {
        if ($actor->role === UserRole::Viewer) {
            throw new DomainException('Viewers cannot change work orders.');
        }

        if ($actor->role === UserRole::ChiefEngineer) {
            return;
        }

        if ($workOrder->assigned_to_id !== $actor->getKey()) {
            throw new DomainException('This work order is not assigned to you.');
        }
    }

    /**
     * @param  array<string, mixed>|null  $metadata
     */
    private function recordHistory(
        WorkOrder $workOrder,
        ?WorkOrderState $from,
        WorkOrderState $to,
        User $actor,
        ?string $reason = null,
        ?array $metadata = null,
    ): void {
        $workOrder->histories()->create([
            'from_state' => $from?->value,
            'to_state' => $to->value,
            'actor_id' => $actor->getKey(),
            'reason' => $reason,
            'metadata' => $metadata,
        ]);
    }

    private function isUniqueViolation(QueryException $exception): bool
    {
        return in_array((string) $exception->getCode(), ['23505', '23000', '19'], true)
            || str_contains($exception->getMessage(), 'work_orders_one_active_per_plan')
            || str_contains($exception->getMessage(), 'UNIQUE constraint failed');
    }
}
