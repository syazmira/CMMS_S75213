<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMeterReadingRequest;
use App\Models\Asset;
use App\Models\MeterReading;
use App\Services\AssetMeterCapability;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MeterReadingController extends Controller
{
    public function index(): View
    {
        return view('meter-readings.index', [
            'assets' => Asset::query()
                ->where('has_running_hour_meter', true)
                ->with('latestMeterReading')
                ->orderBy('code')
                ->get(),
            'recentReadings' => MeterReading::query()
                ->with(['asset', 'recordedBy'])
                ->latest('recorded_at')
                ->limit(20)
                ->get(),
        ]);
    }

    public function store(StoreMeterReadingRequest $request, AuditLogger $auditLogger, AssetMeterCapability $capability): RedirectResponse
    {
        $this->authorize('create', MeterReading::class);

        DB::transaction(function () use ($request, $auditLogger, $capability): void {
            $asset = Asset::query()
                ->whereKey($request->integer('asset_id'))
                ->lockForUpdate()
                ->firstOrFail();

            $capability->assertHasMeterForReading($asset);

            $reading = (string) $request->input('reading_hours');
            $latest = $asset->latestMeterReading;

            if ($latest !== null && bccomp($reading, (string) $latest->reading_hours, 2) < 0) {
                $canOverride = $request->user()->isChiefEngineer() && filled($request->input('note'));

                if (! $canOverride) {
                    throw ValidationException::withMessages([
                        'reading_hours' => sprintf(
                            'Running hours cannot decrease. The latest recorded reading is %s h. A Chief Engineer must record an explained correction.',
                            $latest->reading_hours,
                        ),
                    ]);
                }
            }

            $meterReading = MeterReading::create([
                'asset_id' => $asset->id,
                'reading_hours' => $reading,
                'recorded_at' => $request->date('recorded_at'),
                'recorded_by_id' => $request->user()->id,
                'note' => $request->input('note'),
            ]);

            $auditLogger->log($request->user(), 'meter_reading.recorded', $meterReading, $request->input('note'), [
                'asset_id' => $asset->id,
                'reading_hours' => $reading,
            ]);
        });

        return back()->with('status', 'Meter reading recorded.');
    }
}
