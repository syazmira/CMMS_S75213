<?php

namespace App\Services;

use App\Data\MaintenanceDueResult;
use App\Enums\DueStatus;
use App\Models\MaintenancePlan;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class MaintenanceDueCalculator
{
    public function calculate(
        MaintenancePlan $plan,
        ?CarbonInterface $asOf = null,
        ?string $currentHours = null,
    ): MaintenanceDueResult {
        $asOf ??= CarbonImmutable::now();
        $today = $asOf->copy()->startOfDay();

        $calendarDueDate = null;
        $calendarDue = false;
        $calendarOverdue = false;
        $calendarIncomplete = false;
        $reasons = [];

        if ($plan->trigger_type->usesCalendar()) {
            if ($plan->last_completed_on === null || $plan->interval_days === null) {
                $calendarIncomplete = true;
                $reasons[] = 'Calendar baseline is missing.';
            } else {
                $calendarDueDate = $plan->last_completed_on->copy()->addDays($plan->interval_days)->startOfDay();
                $calendarDue = $today->greaterThanOrEqualTo($calendarDueDate);
                $calendarOverdue = $today->greaterThan($calendarDueDate);

                if ($calendarOverdue) {
                    $reasons[] = sprintf(
                        'Calendar overdue: due %s, %d day(s) ago.',
                        $calendarDueDate->toDateString(),
                        $calendarDueDate->diffInDays($today),
                    );
                } elseif ($calendarDue) {
                    $reasons[] = sprintf('Calendar due today (%s).', $calendarDueDate->toDateString());
                }
            }
        }

        $hoursDueAt = null;
        $hoursDue = false;
        $hoursOverdue = false;
        $hoursIncomplete = false;

        if ($plan->trigger_type->usesRunningHours()) {
            $currentHours ??= $this->currentHoursFor($plan);

            if ($plan->last_completed_hours === null || $plan->interval_hours === null) {
                $hoursIncomplete = true;
                $reasons[] = 'Running-hour baseline is missing.';
            } elseif ($currentHours === null) {
                $hoursIncomplete = true;
                $reasons[] = 'No running-hour reading has been recorded; the hours check is incomplete.';
            } else {
                $hoursDueAt = bcadd((string) $plan->last_completed_hours, (string) $plan->interval_hours, 2);

                if (bccomp($currentHours, $hoursDueAt, 2) >= 0) {
                    $hoursDue = true;
                    $hoursOverdue = bccomp($currentHours, $hoursDueAt, 2) > 0;

                    $reasons[] = $hoursOverdue
                        ? sprintf('Running hours overdue: %.2f h reached, due at %.2f h.', $currentHours, $hoursDueAt)
                        : sprintf('Running hours due: %.2f h reached the %.2f h threshold.', $currentHours, $hoursDueAt);
                }
            }
        }

        $status = match (true) {
            $calendarOverdue || $hoursOverdue => DueStatus::Overdue,
            $calendarDue || $hoursDue => DueStatus::Due,
            $calendarIncomplete || $hoursIncomplete => DueStatus::Incomplete,
            default => DueStatus::NotDue,
        };

        return new MaintenanceDueResult(
            status: $status,
            triggerType: $plan->trigger_type,
            calendarDueDate: $calendarDueDate,
            hoursDueAt: $hoursDueAt,
            currentHours: $currentHours,
            calendarDue: $calendarDue,
            calendarOverdue: $calendarOverdue,
            calendarIncomplete: $calendarIncomplete,
            hoursDue: $hoursDue,
            hoursOverdue: $hoursOverdue,
            hoursIncomplete: $hoursIncomplete,
            reasons: $reasons,
        );
    }

    private function currentHoursFor(MaintenancePlan $plan): ?string
    {
        $latest = $plan->asset?->latestMeterReading;

        return $latest?->reading_hours;
    }
}
