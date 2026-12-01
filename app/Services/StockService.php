<?php

namespace App\Services;

use App\Enums\SpareMovementType;
use App\Enums\UserRole;
use App\Models\SpareItem;
use App\Models\SpareMovement;
use App\Models\User;
use App\Models\WorkOrder;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

final class StockService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function issue(
        SpareItem $spareItem,
        WorkOrder $workOrder,
        User $actor,
        string $quantity,
        ?string $note = null,
        ?string $idempotencyKey = null,
    ): SpareMovement {
        if (bccomp($quantity, '0', 2) <= 0) {
            throw new DomainException('The issued quantity must be greater than zero.');
        }

        if ($actor->role === UserRole::Viewer) {
            throw new DomainException('Viewers cannot record spare issues.');
        }

        if ($actor->role === UserRole::Technician && $workOrder->assigned_to_id !== $actor->getKey()) {
            throw new DomainException('You can only record spares against a work order assigned to you.');
        }

        if (! in_array($actor->role, [UserRole::ChiefEngineer, UserRole::Technician, UserRole::Storekeeper], true)) {
            throw new DomainException('Your role cannot record spare issues.');
        }

        if (! $workOrder->isActive()) {
            throw new DomainException('Spares can only be issued to an active work order.');
        }

        try {
            return DB::transaction(function () use ($spareItem, $workOrder, $actor, $quantity, $note, $idempotencyKey): SpareMovement {
                if ($idempotencyKey !== null) {
                    $existing = $this->existingMovement($idempotencyKey, $spareItem, $workOrder, $quantity);

                    if ($existing !== null) {
                        return $existing;
                    }
                }

                $locked = SpareItem::query()->whereKey($spareItem->getKey())->lockForUpdate()->firstOrFail();
                $newQuantity = bcsub((string) $locked->quantity, $quantity, 2);

                if (bccomp($newQuantity, '0', 2) < 0) {
                    throw new DomainException(sprintf(
                        'Insufficient stock for %s: %s available, %s requested.',
                        $locked->code,
                        $locked->quantity,
                        $quantity,
                    ));
                }

                $locked->update(['quantity' => $newQuantity]);

                $movement = SpareMovement::create([
                    'spare_item_id' => $locked->getKey(),
                    'work_order_id' => $workOrder->getKey(),
                    'quantity_delta' => bcmul($quantity, '-1', 2),
                    'movement_type' => SpareMovementType::Issue,
                    'actor_id' => $actor->getKey(),
                    'idempotency_key' => $idempotencyKey,
                    'occurred_at' => now(),
                    'note' => $note,
                ]);

                $this->auditLogger->log($actor, 'spare_item.issued', $locked, $note, [
                    'work_order_id' => $workOrder->getKey(),
                    'quantity' => $quantity,
                    'quantity_after' => $newQuantity,
                ]);

                return $movement;
            });
        } catch (QueryException $exception) {
            if ($idempotencyKey !== null && $this->isUniqueViolation($exception)) {
                $existing = $this->existingMovement($idempotencyKey, $spareItem, $workOrder, $quantity);

                if ($existing !== null) {
                    return $existing;
                }
            }

            throw $exception;
        }
    }

    public function receive(SpareItem $spareItem, User $actor, string $quantity, ?string $note = null): SpareMovement
    {
        if (! in_array($actor->role, [UserRole::ChiefEngineer, UserRole::Storekeeper], true)) {
            throw new DomainException('Only the Chief Engineer or Storekeeper can record stock receipts.');
        }

        if (bccomp($quantity, '0', 2) <= 0) {
            throw new DomainException('The received quantity must be greater than zero.');
        }

        return DB::transaction(function () use ($spareItem, $actor, $quantity, $note): SpareMovement {
            $locked = SpareItem::query()->whereKey($spareItem->getKey())->lockForUpdate()->firstOrFail();
            $newQuantity = bcadd((string) $locked->quantity, $quantity, 2);
            $locked->update(['quantity' => $newQuantity]);

            $movement = SpareMovement::create([
                'spare_item_id' => $locked->getKey(),
                'quantity_delta' => $quantity,
                'movement_type' => SpareMovementType::Receipt,
                'actor_id' => $actor->getKey(),
                'occurred_at' => now(),
                'note' => $note,
            ]);

            $this->auditLogger->log($actor, 'spare_item.received', $locked, $note, [
                'quantity' => $quantity,
                'quantity_after' => $newQuantity,
            ]);

            return $movement;
        });
    }

    public function correct(SpareItem $spareItem, User $actor, string $newQuantity, string $reason): SpareMovement
    {
        if (! in_array($actor->role, [UserRole::ChiefEngineer, UserRole::Storekeeper], true)) {
            throw new DomainException('Only the Chief Engineer or Storekeeper can correct stock levels.');
        }

        if (trim($reason) === '') {
            throw new DomainException('A reason is required for a stock correction.');
        }

        if (bccomp($newQuantity, '0', 2) < 0) {
            throw new DomainException('Stock cannot be negative.');
        }

        return DB::transaction(function () use ($spareItem, $actor, $newQuantity, $reason): SpareMovement {
            $locked = SpareItem::query()->whereKey($spareItem->getKey())->lockForUpdate()->firstOrFail();
            $quantityBefore = (string) $locked->quantity;
            $delta = bcsub($newQuantity, $quantityBefore, 2);

            if (bccomp($delta, '0', 2) === 0) {
                throw new DomainException('The corrected quantity matches the current stock level.');
            }

            $locked->update(['quantity' => $newQuantity]);

            $movement = SpareMovement::create([
                'spare_item_id' => $locked->getKey(),
                'quantity_delta' => $delta,
                'movement_type' => SpareMovementType::Correction,
                'actor_id' => $actor->getKey(),
                'occurred_at' => now(),
                'note' => $reason,
            ]);

            $this->auditLogger->log($actor, 'spare_item.corrected', $locked, $reason, [
                'quantity_before' => $quantityBefore,
                'quantity_after' => $newQuantity,
            ]);

            return $movement;
        });
    }

    private function existingMovement(
        string $idempotencyKey,
        SpareItem $spareItem,
        WorkOrder $workOrder,
        string $quantity,
    ): ?SpareMovement {
        $existing = SpareMovement::query()->where('idempotency_key', $idempotencyKey)->first();

        if ($existing === null) {
            return null;
        }

        $sameTarget = $existing->spare_item_id === $spareItem->getKey()
            && $existing->work_order_id === $workOrder->getKey();
        $sameQuantity = bccomp((string) $existing->quantity_delta, bcmul($quantity, '-1', 2), 2) === 0;

        if (! $sameTarget || ! $sameQuantity) {
            throw new DomainException('This idempotency key has already been used for a different stock issue.');
        }

        return $existing;
    }

    private function isUniqueViolation(QueryException $exception): bool
    {
        return in_array((string) $exception->getCode(), ['23505', '23000', '19'], true)
            || str_contains($exception->getMessage(), 'spare_movements_idempotency_key_unique')
            || str_contains($exception->getMessage(), 'UNIQUE constraint failed');
    }
}
