<?php

namespace App\Enums;

enum WorkOrderState: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case Submitted = 'submitted';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::InProgress => 'In progress',
            self::Submitted => 'Submitted',
            self::Closed => 'Closed',
        };
    }

    public function isActive(): bool
    {
        return $this !== self::Closed;
    }

    /**
     * @return array<int, string>
     */
    public static function activeValues(): array
    {
        return [self::Open->value, self::InProgress->value, self::Submitted->value];
    }
}
