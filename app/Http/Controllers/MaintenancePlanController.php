<?php

namespace App\Http\Controllers;

use App\Enums\DueStatus;
use App\Enums\TriggerType;
use App\Enums\UserRole;
use App\Http\Requests\MaintenancePlanRequest;
use App\Models\Asset;
use App\Models\MaintenancePlan;
use App\Models\User;
use App\Services\AssetMeterCapability;
use App\Services\AuditLogger;
use App\Services\MaintenanceDueCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MaintenancePlanController extends Controller
{
    public function index(Request $request, MaintenanceDueCalculator $calculator): View
    {
        $this->authorize('viewAny', MaintenancePlan::class);

        $plans = MaintenancePlan::query()
            ->with(['asset.latestMeterReading'])
            ->orderBy('code')
            ->get();

        $results = $plans->mapWithKeys(fn (MaintenancePlan $plan) => [$plan->id => $calculator->calculate($plan)]);

        $statusFilter = $request->query('status');

        if (in_array($statusFilter, array_column(DueStatus::cases(), 'value'), true)) {
            $plans = $plans->filter(fn (MaintenancePlan $plan) => $results[$plan->id]->status->value === $statusFilter)->values();
        }

        return view('plans.index', [
            'plans' => $plans,
            'results' => $results,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', MaintenancePlan::class);

        return view('plans.form', [
            'plan' => new MaintenancePlan,
            'assets' => Asset::orderBy('code')->get(),
            'triggers' => TriggerType::cases(),
        ]);
    }

    public function store(MaintenancePlanRequest $request, AuditLogger $auditLogger, AssetMeterCapability $capability): RedirectResponse
    {
        $this->authorize('create', MaintenancePlan::class);

        $plan = DB::transaction(function () use ($request, $auditLogger, $capability): MaintenancePlan {
            $data = $request->validated();
            $asset = Asset::query()
                ->whereKey($data['asset_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $capability->assertSupportsTrigger($asset, TriggerType::from($data['trigger_type']));

            $plan = MaintenancePlan::create($data);

            $auditLogger->log($request->user(), 'maintenance_plan.created', $plan);

            return $plan;
        });

        return redirect()
            ->route('plans.show', $plan)
            ->with('status', 'Maintenance plan created.');
    }

    public function show(MaintenancePlan $plan, MaintenanceDueCalculator $calculator): View
    {
        $this->authorize('view', $plan);

        $plan->load(['asset.vessel', 'asset.latestMeterReading']);

        return view('plans.show', [
            'plan' => $plan,
            'result' => $calculator->calculate($plan),
            'workOrders' => $plan->workOrders()->with('assignedTo')->latest('id')->get(),
            'technicians' => User::query()
                ->where('role', UserRole::Technician)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function edit(MaintenancePlan $plan): View
    {
        $this->authorize('update', $plan);

        return view('plans.form', [
            'plan' => $plan,
            'assets' => Asset::orderBy('code')->get(),
            'triggers' => TriggerType::cases(),
        ]);
    }

    public function update(MaintenancePlanRequest $request, MaintenancePlan $plan, AuditLogger $auditLogger, AssetMeterCapability $capability): RedirectResponse
    {
        $this->authorize('update', $plan);

        $plan = DB::transaction(function () use ($request, $plan, $auditLogger, $capability): MaintenancePlan {
            $data = $request->validated();
            $asset = Asset::query()
                ->whereKey($data['asset_id'])
                ->lockForUpdate()
                ->firstOrFail();
            $plan = MaintenancePlan::query()
                ->whereKey($plan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $capability->assertSupportsTrigger($asset, TriggerType::from($data['trigger_type']));

            $plan->update($data);

            $auditLogger->log($request->user(), 'maintenance_plan.updated', $plan);

            return $plan;
        });

        return redirect()
            ->route('plans.show', $plan)
            ->with('status', 'Maintenance plan updated.');
    }
}
