<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\IssueSpareRequest;
use App\Http\Requests\StockCorrectionRequest;
use App\Http\Requests\StockReceiptRequest;
use App\Models\SpareItem;
use App\Models\WorkOrder;
use App\Services\StockService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SpareItemController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', SpareItem::class);

        $spares = SpareItem::query()->orderBy('code')->get();

        if ($request->boolean('low_stock')) {
            $spares = $spares->filter(fn (SpareItem $item) => $item->isLowStock())->values();
        }

        return view('spares.index', [
            'spares' => $spares,
            'lowStockOnly' => $request->boolean('low_stock'),
        ]);
    }

    public function show(SpareItem $spareItem, Request $request): View
    {
        $this->authorize('view', $spareItem);

        $workOrders = WorkOrder::query()
            ->active()
            ->with('maintenancePlan.asset')
            ->when(
                $request->user()->role === UserRole::Technician,
                fn ($query) => $query->where('assigned_to_id', $request->user()->id),
            )
            ->orderBy('id')
            ->get();

        return view('spares.show', [
            'spareItem' => $spareItem,
            'movements' => $spareItem->movements()
                ->with(['actor', 'workOrder.maintenancePlan'])
                ->latest('occurred_at')
                ->paginate(20),
            'activeWorkOrders' => $workOrders,
        ]);
    }

    public function issue(IssueSpareRequest $request, SpareItem $spareItem, StockService $stockService): RedirectResponse
    {
        $workOrder = WorkOrder::findOrFail($request->integer('work_order_id'));

        $this->authorize('issue', [$spareItem, $workOrder]);

        try {
            $stockService->issue(
                $spareItem,
                $workOrder,
                $request->user(),
                (string) $request->input('quantity'),
                $request->input('note'),
                $request->input('idempotency_key'),
            );
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['spare' => $exception->getMessage()]);
        }

        return back()->with('status', 'Spare issued and stock updated.');
    }

    public function receive(StockReceiptRequest $request, SpareItem $spareItem, StockService $stockService): RedirectResponse
    {
        $this->authorize('manage', $spareItem);

        try {
            $stockService->receive(
                $spareItem,
                $request->user(),
                (string) $request->input('quantity'),
                $request->input('note'),
            );
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['spare' => $exception->getMessage()]);
        }

        return back()->with('status', 'Stock receipt recorded.');
    }

    public function correct(StockCorrectionRequest $request, SpareItem $spareItem, StockService $stockService): RedirectResponse
    {
        $this->authorize('manage', $spareItem);

        try {
            $stockService->correct(
                $spareItem,
                $request->user(),
                (string) $request->input('quantity'),
                (string) $request->input('reason'),
            );
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['spare' => $exception->getMessage()]);
        }

        return back()->with('status', 'Stock correction recorded.');
    }
}
