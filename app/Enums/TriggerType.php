<?php

namespace App\Enums;

enum TriggerType: string
{
    case Calendar = 'calendar';
    case RunningHours = 'running_hours';
    case Dual = 'dual';

    public function label(): string
    {
        return match ($this) {
            self::Calendar => 'Calendar',
            self::RunningHours => 'Running hours',
            self::Dual => 'Dual trigger',
        };
    }

    public function usesCalendar(): bool
    {
        return $this !== self::RunningHours;
    }

    public function usesRunningHours(): bool
    {
        return $this !== self::Calendar;
    }
}
