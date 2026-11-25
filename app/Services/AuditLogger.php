<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

final class AuditLogger
{
    /**
     * @param  array<string, mixed>  $changes
     */
    public function log(
        ?User $actor,
        string $action,
        Model $subject,
        ?string $reason = null,
        array $changes = [],
    ): AuditEvent {
        return AuditEvent::create([
            'actor_id' => $actor?->id,
            'action' => $action,
            'auditable_type' => $subject->getMorphClass(),
            'auditable_id' => $subject->getKey(),
            'reason' => $reason,
            'changes' => $changes === [] ? null : $changes,
        ]);
    }
}
