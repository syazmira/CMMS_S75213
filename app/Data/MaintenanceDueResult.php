<?php

namespace App\Data;

use App\Enums\DueStatus;
use App\Enums\TriggerType;
use Carbon\CarbonInterface;

final readonly class MaintenanceDueResult
{
    /**
     * @param  array<int, string>  $reasons
     */
    public function __construct(
        public DueStatus $status,
        public TriggerType $triggerType,
        public ?CarbonInterface $calendarDueDate = null,
        public ?string $hoursDueAt = null,
        public ?string $currentHours = null,
        public bool $calendarDue = false,
        public bool $calendarOverdue = false,
        public bool $calendarIncomplete = false,
        public bool $hoursDue = false,
        public bool $hoursOverdue = false,
        public bool $hoursIncomplete = false,
        public array $reasons = [],
    ) {}

    public function isDueOrOverdue(): bool
    {
        return $this->status->isDueOrOverdue();
    }

    public function triggerLabel(): string
    {
        return match (true) {
            $this->calendarDue && $this->hoursDue => 'Calendar and running hours',
            $this->calendarDue => 'Calendar',
            $this->hoursDue => 'Running hours',
            default => 'None',
        };
    }

    public function reason(): string
    {
        return $this->reasons === [] ? 'Within schedule' : implode(' ', $this->reasons);
    }
}
