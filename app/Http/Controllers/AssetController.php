<?php

namespace App\Http\Controllers;

use App\Enums\ServiceStatus;
use App\Models\Asset;
use App\Models\Vessel;
use App\Services\AssetMeterCapability;
use App\Services\AuditLogger;
use App\Services\MaintenanceDueCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AssetController extends Controller
{
    public function index(MaintenanceDueCalculator $calculator): View
    {
        $this->authorize('viewAny', Asset::class);

        $assets = Asset::query()
            ->with(['vessel', 'latestMeterReading', 'maintenancePlans'])
            ->orderBy('code')
            ->get();

        $dueByPlan = [];

        foreach ($assets as $asset) {
            foreach ($asset->maintenancePlans as $plan) {
                $dueByPlan[$plan->id] = $calculator->calculate($plan);
            }
        }

        return view('assets.index', [
            'assets' => $assets,
            'dueByPlan' => $dueByPlan,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Asset::class);

        return view('assets.form', [
            'asset' => new Asset,
            'vessels' => Vessel::orderBy('name')->get(),
            'statuses' => ServiceStatus::cases(),
        ]);
    }

    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('create', Asset::class);

        $asset = DB::transaction(function () use ($request, $auditLogger): Asset {
            $asset = Asset::create($this->validated($request));

            $auditLogger->log(
                $request->user(),
                'asset.created',
                $asset,
                null,
                $this->auditAttributes($asset),
            );

            return $asset;
        });

        return redirect()
            ->route('assets.show', $asset)
            ->with('status', 'Asset created.');
    }

    public function show(Asset $asset, MaintenanceDueCalculator $calculator): View
    {
        $this->authorize('view', $asset);

        $asset->load(['vessel', 'latestMeterReading', 'meterReadings' => fn ($query) => $query->with('recordedBy')->latest('recorded_at')->limit(10)]);

        $plans = $asset->maintenancePlans()->orderBy('code')->get();

        return view('assets.show', [
            'asset' => $asset,
            'plans' => $plans,
            'dueByPlan' => $plans->mapWithKeys(fn ($plan) => [$plan->id => $calculator->calculate($plan)]),
        ]);
    }

    public function edit(Asset $asset): View
    {
        $this->authorize('update', $asset);

        return view('assets.form', [
            'asset' => $asset,
            'vessels' => Vessel::orderBy('name')->get(),
            'statuses' => ServiceStatus::cases(),
        ]);
    }

    public function update(Request $request, Asset $asset, AuditLogger $auditLogger, AssetMeterCapability $capability): RedirectResponse
    {
        $this->authorize('update', $asset);

        $asset = DB::transaction(function () use ($request, $asset, $auditLogger, $capability): Asset {
            $asset = Asset::query()->whereKey($asset->getKey())->lockForUpdate()->firstOrFail();

            $data = $this->validated($request, $asset);

            if ($asset->has_running_hour_meter && ! $data['has_running_hour_meter']) {
                $capability->assertCanRemoveMeter($asset);
            }

            $before = $this->auditAttributes($asset);

            $asset->update($data);
            $asset->refresh();

            $changes = [];

            foreach ($this->auditAttributes($asset) as $field => $value) {
                if ($before[$field] !== $value) {
                    $changes[$field] = ['from' => $before[$field], 'to' => $value];
                }
            }

            $auditLogger->log($request->user(), 'asset.updated', $asset, null, $changes);

            return $asset;
        });

        return redirect()
            ->route('assets.show', $asset)
            ->with('status', 'Asset updated.');
    }

    /**
     * @return array<string, int|string|bool|null>
     */
    private function auditAttributes(Asset $asset): array
    {
        return [
            'vessel_id' => (int) $asset->vessel_id,
            'code' => $asset->code,
            'name' => $asset->name,
            'subsystem' => $asset->subsystem,
            'location' => $asset->location,
            'criticality' => $asset->criticality->value,
            'service_status' => $asset->service_status->value,
            'has_running_hour_meter' => (bool) $asset->has_running_hour_meter,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Asset $asset = null): array
    {
        $data = $request->validate([
            'vessel_id' => ['required', 'integer', 'exists:vessels,id'],
            'code' => ['required', 'string', 'max:20', 'unique:assets,code'.($asset ? ','.$asset->id : '')],
            'name' => ['required', 'string', 'max:255'],
            'subsystem' => ['required', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:255'],
            'criticality' => ['required', 'in:low,medium,high,critical'],
            'service_status' => ['required', 'in:in_service,withdrawn,under_maintenance'],
            'has_running_hour_meter' => ['nullable', 'boolean'],
        ]);

        $data['has_running_hour_meter'] = $request->boolean('has_running_hour_meter');

        return $data;
    }
}
