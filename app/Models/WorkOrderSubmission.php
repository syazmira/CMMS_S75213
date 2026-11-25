<?php

namespace App\Models;

use Database\Factories\WorkOrderSubmissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'work_order_id',
    'submitted_by_id',
    'submitted_at',
    'completed_on',
    'completed_hours',
    'completion_evidence',
    'returned_at',
    'return_reason',
    'closed_at',
])]
class WorkOrderSubmission extends Model
{
    /** @use HasFactory<WorkOrderSubmissionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'completed_on' => 'date',
            'completed_hours' => 'decimal:2',
            'returned_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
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
    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by_id');
    }
}
