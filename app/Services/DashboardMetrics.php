<?php

namespace App\Services;

use App\Data\MaintenanceDueResult;
use App\Enums\DueStatus;
use App\Enums\WorkOrderState;
use App\Models\MaintenancePlan;
use App\Models\SpareItem;
use App\Models\WorkOrder;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

final class DashboardMetrics
{
    public function __construct(private readonly MaintenanceDueCalculator $calculator) {}

    /**
     * @return array{
     *     due: int,
     *     overdue: int,
     *     incomplete: int,
     *     not_due: int,
     *     total_plans: int,
     *     work_orders: array<string, int>,
     *     low_stock: Collection<int, SpareItem>,
     *     due_plans: array<int, array{plan: MaintenancePlan, result: MaintenanceDueResult}>
     * }
     */
    public function summary(?CarbonInterface $asOf = null): array
    {
        $plans = MaintenancePlan::query()
            ->active()
            ->with(['asset.latestMeterReading'])
            ->orderBy('code')
            ->get();

        $counts = [
            DueStatus::Due->value => 0,
            DueStatus::Overdue->value => 0,
            DueStatus::Incomplete->value => 0,
            DueStatus::NotDue->value => 0,
        ];

        $duePlans = [];

        foreach ($plans as $plan) {
            $result = $this->calculator->calculate($plan, $asOf);
            $counts[$result->status->value]++;

            if ($result->isDueOrOverdue()) {
                $duePlans[] = ['plan' => $plan, 'result' => $result];
            }
        }

        $rank = [DueStatus::Overdue->value => 0, DueStatus::Due->value => 1];
        usort($duePlans, fn (array $a, array $b): int => ($rank[$a['result']->status->value] ?? 2) <=> ($rank[$b['result']->status->value] ?? 2));

        $workOrderCounts = WorkOrder::query()
            ->selectRaw('state, count(*) as aggregate')
            ->groupBy('state')
            ->pluck('aggregate', 'state')
            ->all();

        return [
            'due' => $counts[DueStatus::Due->value],
            'overdue' => $counts[DueStatus::Overdue->value],
            'incomplete' => $counts[DueStatus::Incomplete->value],
            'not_due' => $counts[DueStatus::NotDue->value],
            'total_plans' => $plans->count(),
            'work_orders' => array_merge(
                array_fill_keys(array_map(fn (WorkOrderState $state): string => $state->value, WorkOrderState::cases()), 0),
                array_map('intval', $workOrderCounts),
            ),
            'low_stock' => SpareItem::query()
                ->whereColumn('quantity', '<=', 'reorder_level')
                ->orderBy('code')
                ->get(),
            'due_plans' => $duePlans,
        ];
    }
}
