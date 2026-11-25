<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\MaintenancePlan;
use App\Models\SpareItem;
use App\Models\WorkOrder;
use App\Services\MaintenanceDueCalculator;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function plans(MaintenanceDueCalculator $calculator): StreamedResponse
    {
        $rows = MaintenancePlan::query()
            ->with('asset.latestMeterReading')
            ->orderBy('code')
            ->get()
            ->map(function (MaintenancePlan $plan) use ($calculator): array {
                $result = $calculator->calculate($plan);

                return [
                    $plan->code,
                    $plan->asset->code,
                    $plan->asset->name,
                    $plan->title,
                    $plan->trigger_type->label(),
                    $plan->interval_days,
                    $plan->interval_hours,
                    $plan->last_completed_on?->toDateString(),
                    $plan->last_completed_hours,
                    $result->calendarDueDate?->toDateString(),
                    $result->hoursDueAt,
                    $result->currentHours,
                    $result->status->label(),
                    $result->triggerLabel(),
                    $result->reason(),
                ];
            });

        return $this->csv('maintenance-plans.csv', [
            'Plan code', 'Asset code', 'Asset', 'Task', 'Trigger', 'Interval days', 'Interval hours',
            'Last completed on', 'Last completed hours', 'Calendar due date', 'Hours due at', 'Current hours',
            'Status', 'Trigger causing status', 'Reason',
        ], $rows);
    }

    public function workOrders(): StreamedResponse
    {
        $rows = WorkOrder::query()
            ->with(['maintenancePlan.asset', 'assignedTo', 'approvedBy'])
            ->orderBy('id')
            ->get()
            ->map(fn (WorkOrder $order): array => [
                'WO-'.$order->id,
                $order->maintenancePlan->code,
                $order->maintenancePlan->asset->code,
                $order->maintenancePlan->title,
                $order->state->label(),
                $order->assignedTo?->name,
                $order->created_at?->toDateTimeString(),
                $order->started_at?->toDateTimeString(),
                $order->submitted_at?->toDateTimeString(),
                $order->completed_on?->toDateString(),
                $order->completed_hours,
                $order->closed_at?->toDateTimeString(),
                $order->approvedBy?->name,
            ]);

        return $this->csv('work-orders.csv', [
            'Work order', 'Plan code', 'Asset code', 'Task', 'State', 'Assigned to',
            'Created at', 'Started at', 'Submitted at', 'Completed on', 'Completed hours', 'Closed at', 'Approved by',
        ], $rows);
    }

    public function spares(): StreamedResponse
    {
        $rows = SpareItem::query()
            ->withCount('movements')
            ->orderBy('code')
            ->get()
            ->map(fn (SpareItem $item): array => [
                $item->code,
                $item->description,
                $item->stock_unit,
                $item->quantity,
                $item->reorder_level,
                $item->isOutOfStock() ? 'Out of stock' : ($item->isLowStock() ? 'Low stock' : 'In stock'),
                $item->movements_count,
            ]);

        return $this->csv('spares.csv', [
            'Spare code', 'Description', 'Unit', 'Quantity', 'Reorder level', 'Status', 'Movements',
        ], $rows);
    }

    public function history(): StreamedResponse
    {
        $rows = WorkOrder::query()
            ->where('state', 'closed')
            ->with(['maintenancePlan.asset', 'assignedTo', 'approvedBy'])
            ->latest('closed_at')
            ->get()
            ->map(fn (WorkOrder $order): array => [
                'WO-'.$order->id,
                $order->maintenancePlan->asset->code,
                $order->maintenancePlan->title,
                $order->assignedTo?->name,
                $order->completed_on?->toDateString(),
                $order->completed_hours,
                $order->closed_at?->toDateTimeString(),
                $order->approvedBy?->name,
                $order->completion_evidence,
            ]);

        return $this->csv('closed-work-orders.csv', [
            'Work order', 'Asset code', 'Task', 'Assigned to', 'Completed on', 'Completed hours',
            'Closed at', 'Approved by', 'Evidence',
        ], $rows);
    }

    public function audit(): StreamedResponse
    {
        $rows = AuditEvent::query()
            ->with('actor')
            ->latest('created_at')
            ->get()
            ->map(fn (AuditEvent $event): array => [
                $event->created_at?->toDateTimeString(),
                $event->actor?->name,
                $event->action,
                $event->auditable_type,
                $event->auditable_id,
                $event->reason,
                $event->changes === null ? null : json_encode($event->changes),
            ]);

        return $this->csv('audit-events.csv', [
            'Timestamp', 'Actor', 'Action', 'Record type', 'Record ID', 'Reason', 'Changes',
        ], $rows);
    }

    /**
     * @param  array<int, string>  $headers
     * @param  Collection<int, array<int, mixed>>  $rows
     */
    private function csv(string $filename, array $headers, Collection $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers);

            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
