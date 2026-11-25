<?php

namespace App\Models;

use App\Enums\SpareMovementType;
use Database\Factories\SpareMovementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'spare_item_id',
    'work_order_id',
    'quantity_delta',
    'movement_type',
    'actor_id',
    'idempotency_key',
    'occurred_at',
    'note',
])]
class SpareMovement extends Model
{
    /** @use HasFactory<SpareMovementFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity_delta' => 'decimal:2',
            'movement_type' => SpareMovementType::class,
            'occurred_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SpareItem, $this>
     */
    public function spareItem(): BelongsTo
    {
        return $this->belongsTo(SpareItem::class);
    }

    /**
     * @return BelongsTo<WorkOrder, $this>
     */
    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
