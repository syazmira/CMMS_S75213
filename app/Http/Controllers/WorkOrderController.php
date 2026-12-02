<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Enums\WorkOrderState;
use App\Http\Requests\AssignWorkOrderRequest;
use App\Http\Requests\ReturnWorkOrderRequest;
use App\Http\Requests\StoreWorkOrderRequest;
use App\Http\Requests\SubmitWorkOrderRequest;
use App\Models\MaintenancePlan;
use App\Models\SpareItem;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\StockService;
use App\Services\WorkOrderWorkflow;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkOrderController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', WorkOrder::class);

        $query = WorkOrder::query()
            ->with(['maintenancePlan.asset', 'assignedTo'])
            ->latest('id');

        if ($request->user()->role === UserRole::Technician) {
            $query->where('assigned_to_id', $request->user()->id);
        }

        $stateFilter = $request->query('state');

        if (in_array($stateFilter, array_column(WorkOrderState::cases(), 'value'), true)) {
            $query->where('state', $stateFilter);
        }

        return view('work-orders.index', [
            'workOrders' => $query->paginate(20)->withQueryString(),
            'stateFilter' => $stateFilter,
            'states' => WorkOrderState::cases(),
        ]);
    }

    public function show(Request $request, WorkOrder $workOrder): View
    {
        $this->authorize('view', $workOrder);

        $workOrder->load([
            'maintenancePlan.asset',
            'assignedTo',
            'createdBy',
            'startedBy',
            'submittedBy',
            'approvedBy',
            'histories.actor',
            'submissions.submittedBy',
            'spareMovements.spareItem',
            'spareMovements.actor',
        ]);

        $availableSpares = $request->user()->role === UserRole::Viewer
            ? collect()
            : SpareItem::orderBy('code')->get();

        $assignableTechnicians = $request->user()->can('assign', $workOrder)
            ? User::query()
                ->where('role', UserRole::Technician)
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
            : collect();

        return view('work-orders.show', [
            'workOrder' => $workOrder,
            'availableSpares' => $availableSpares,
            'assignableTechnicians' => $assignableTechnicians,
        ]);
    }

    public function store(StoreWorkOrderRequest $request, WorkOrderWorkflow $workflow): RedirectResponse
    {
        $this->authorize('create', WorkOrder::class);

        $plan = MaintenancePlan::findOrFail($request->integer('maintenance_plan_id'));
        $assignee = $request->filled('assigned_to_id') ? User::find($request->integer('assigned_to_id')) : null;

        try {
            $workOrder = $workflow->open($plan, $request->user(), $assignee);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['work_order' => $exception->getMessage()]);
        }

        return redirect()
            ->route('work-orders.show', $workOrder)
            ->with('status', 'Work order created.');
    }

    public function start(Request $request, WorkOrder $workOrder, WorkOrderWorkflow $workflow): RedirectResponse
    {
        $this->authorize('start', $workOrder);

        try {
            $workflow->start($workOrder, $request->user());
        } catch (DomainException $exception) {
            return back()->withErrors(['work_order' => $exception->getMessage()]);
        }

        return back()->with('status', 'Work started.');
    }

    public function submit(SubmitWorkOrderRequest $request, WorkOrder $workOrder, WorkOrderWorkflow $workflow): RedirectResponse
    {
        $this->authorize('submit', $workOrder);

        try {
            $workflow->submit($workOrder, $request->user(), $request->validated());
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['work_order' => $exception->getMessage()]);
        }

        return back()->with('status', 'Work submitted for approval.');
    }

    public function returnToProgress(ReturnWorkOrderRequest $request, WorkOrder $workOrder, WorkOrderWorkflow $workflow): RedirectResponse
    {
        $this->authorize('returnToProgress', $workOrder);

        try {
            $workflow->returnToProgress($workOrder, $request->user(), $request->string('reason')->toString());
        } catch (DomainException $exception) {
            return back()->withErrors(['work_order' => $exception->getMessage()]);
        }

        return back()->with('status', 'Work order returned to the technician.');
    }

    public function assign(AssignWorkOrderRequest $request, WorkOrder $workOrder, WorkOrderWorkflow $workflow): RedirectResponse
    {
        $this->authorize('assign', $workOrder);

        $assignee = User::findOrFail($request->integer('assigned_to_id'));

        try {
            $workflow->assign($workOrder, $request->user(), $assignee);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['assigned_to_id' => $exception->getMessage()]);
        }

        return back()->with('status', 'Work order assigned.');
    }

    public function close(Request $request, WorkOrder $workOrder, WorkOrderWorkflow $workflow): RedirectResponse
    {
        $this->authorize('close', $workOrder);

        try {
            $workflow->close($workOrder, $request->user());
        } catch (DomainException $exception) {
            return back()->withErrors(['work_order' => $exception->getMessage()]);
        }

        return back()->with('status', 'Work order closed and the maintenance baseline advanced.');
    }

    public function issueSpare(
        Request $request,
        WorkOrder $workOrder,
        SpareItem $spareItem,
        StockService $stockService,
    ): RedirectResponse {
        $this->authorize('issue', [$spareItem, $workOrder]);

        $data = $request->validate([
            'quantity' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'note' => ['nullable', 'string', 'max:255'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ]);

        try {
            $stockService->issue(
                $spareItem,
                $workOrder,
                $request->user(),
                (string) $data['quantity'],
                $data['note'] ?? null,
                $data['idempotency_key'] ?? null,
            );
        } catch (DomainException $exception) {
            return back()->withErrors(['spare' => $exception->getMessage()]);
        }

        return back()->with('status', 'Spare issued and stock updated.');
    }
}
