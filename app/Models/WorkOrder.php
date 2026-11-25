<?php

namespace App\Models;

use App\Enums\WorkOrderState;
use Database\Factories\WorkOrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'maintenance_plan_id',
    'state',
    'assigned_to_id',
    'created_by_id',
    'started_at',
    'started_by_id',
    'submitted_at',
    'submitted_by_id',
    'completed_on',
    'completed_hours',
    'completion_evidence',
    'returned_at',
    'return_reason',
    'closed_at',
    'approved_by_id',
])]
class WorkOrder extends Model
{
    /** @use HasFactory<WorkOrderFactory> */
    use HasFactory;

    protected $attributes = [
        'state' => 'open',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'state' => WorkOrderState::class,
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'completed_on' => 'date',
            'completed_hours' => 'decimal:2',
            'returned_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<MaintenancePlan, $this>
     */
    public function maintenancePlan(): BelongsTo
    {
        return $this->belongsTo(MaintenancePlan::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function startedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'started_by_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_id');
    }

    /**
     * @return HasMany<WorkOrderSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(WorkOrderSubmission::class);
    }

    /**
     * @return HasMany<WorkOrderHistory, $this>
     */
    public function histories(): HasMany
    {
        return $this->hasMany(WorkOrderHistory::class);
    }

    /**
     * @return HasMany<SpareMovement, $this>
     */
    public function spareMovements(): HasMany
    {
        return $this->hasMany(SpareMovement::class);
    }

    public function isActive(): bool
    {
        return $this->state->isActive();
    }

    /**
     * @param  Builder<WorkOrder>  $query
     * @return Builder<WorkOrder>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('state', WorkOrderState::activeValues());
    }

    /**
     * @param  Builder<WorkOrder>  $query
     * @return Builder<WorkOrder>
     */
    public function scopeAssignedTo(Builder $query, int $userId): Builder
    {
        return $query->where('assigned_to_id', $userId);
    }
}
