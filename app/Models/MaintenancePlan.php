<?php

namespace App\Models;

use App\Enums\TriggerType;
use App\Enums\WorkOrderState;
use Database\Factories\MaintenancePlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'asset_id',
    'code',
    'title',
    'task_description',
    'trigger_type',
    'interval_days',
    'interval_hours',
    'last_completed_on',
    'last_completed_hours',
    'source_label',
    'is_active',
])]
class MaintenancePlan extends Model
{
    /** @use HasFactory<MaintenancePlanFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'trigger_type' => TriggerType::class,
            'interval_days' => 'integer',
            'interval_hours' => 'decimal:2',
            'last_completed_on' => 'date',
            'last_completed_hours' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Asset, $this>
     */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    /**
     * @return HasMany<WorkOrder, $this>
     */
    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class);
    }

    /**
     * @return HasOne<WorkOrder, $this>
     */
    public function activeWorkOrder(): HasOne
    {
        return $this->hasOne(WorkOrder::class)->whereIn('state', WorkOrderState::activeValues());
    }

    /**
     * @param  Builder<MaintenancePlan>  $query
     * @return Builder<MaintenancePlan>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
