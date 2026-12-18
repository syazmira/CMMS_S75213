<?php

namespace App\Http\Requests;

use App\Enums\TriggerType;
use App\Models\Asset;
use App\Models\MaintenancePlan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class MaintenancePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $plan = $this->route('plan');
        $planId = $plan instanceof MaintenancePlan ? $plan->getKey() : null;

        return [
            'asset_id' => ['required', 'integer', 'exists:assets,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('maintenance_plans', 'code')->ignore($planId)],
            'title' => ['required', 'string', 'max:255'],
            'task_description' => ['required', 'string', 'max:2000'],
            'trigger_type' => ['required', Rule::enum(TriggerType::class)],
            'interval_days' => ['nullable', 'required_if:trigger_type,calendar,dual', 'integer', 'min:1', 'max:3650'],
            'interval_hours' => ['nullable', 'required_if:trigger_type,running_hours,dual', 'numeric', 'gt:0', 'max:999999'],
            'last_completed_on' => ['nullable', 'required_if:trigger_type,calendar,dual', 'date', 'before_or_equal:today'],
            'last_completed_hours' => ['nullable', 'required_if:trigger_type,running_hours,dual', 'numeric', 'min:0', 'max:999999'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $trigger = TriggerType::tryFrom((string) $this->input('trigger_type'));

                if (! $trigger?->usesRunningHours() || $validator->errors()->has('asset_id')) {
                    return;
                }

                $assetId = $this->input('asset_id');

                if (! is_numeric($assetId)) {
                    return;
                }

                $asset = Asset::query()->find((int) $assetId);

                if ($asset !== null && ! $asset->has_running_hour_meter) {
                    $validator->errors()->add(
                        'asset_id',
                        'Running-hour and dual-trigger plans require an asset with a running-hour meter.',
                    );
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $trigger = TriggerType::tryFrom((string) $this->input('trigger_type'));

        $this->merge([
            'interval_days' => $trigger?->usesCalendar() ? $this->input('interval_days') : null,
            'last_completed_on' => $trigger?->usesCalendar() ? $this->input('last_completed_on') : null,
            'interval_hours' => $trigger?->usesRunningHours() ? $this->input('interval_hours') : null,
            'last_completed_hours' => $trigger?->usesRunningHours() ? $this->input('last_completed_hours') : null,
            'is_active' => $this->boolean('is_active'),
        ]);
    }
}
