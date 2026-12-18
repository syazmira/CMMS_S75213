<?php

namespace App\Services;

use App\Enums\TriggerType;
use App\Models\Asset;
use Illuminate\Validation\ValidationException;

final class AssetMeterCapability
{
    public const string METER_REQUIRED_FOR_TRIGGER = 'Running-hour and dual-trigger plans require an asset with a running-hour meter.';

    public const string METER_REQUIRED_FOR_READING = 'The selected asset does not have a running-hour meter.';

    public const string METER_REMOVAL_BLOCKED = 'The running-hour meter cannot be removed while meter readings or running-hour/dual-trigger maintenance plans exist for this asset.';

    public function assertSupportsTrigger(Asset $asset, TriggerType $trigger): void
    {
        if ($trigger->usesRunningHours() && ! $asset->has_running_hour_meter) {
            throw ValidationException::withMessages([
                'asset_id' => self::METER_REQUIRED_FOR_TRIGGER,
            ]);
        }
    }

    public function assertHasMeterForReading(Asset $asset): void
    {
        if (! $asset->has_running_hour_meter) {
            throw ValidationException::withMessages([
                'asset_id' => self::METER_REQUIRED_FOR_READING,
            ]);
        }
    }

    public function assertCanRemoveMeter(Asset $asset): void
    {
        $hasDependentRecords = $asset->meterReadings()->exists()
            || $asset->maintenancePlans()
                ->whereIn('trigger_type', [
                    TriggerType::RunningHours->value,
                    TriggerType::Dual->value,
                ])
                ->exists();

        if ($hasDependentRecords) {
            throw ValidationException::withMessages([
                'has_running_hour_meter' => self::METER_REMOVAL_BLOCKED,
            ]);
        }
    }
}
