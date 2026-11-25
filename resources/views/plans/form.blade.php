@extends('layouts.app')

@section('title', $plan->exists ? 'Edit '.$plan->code : 'New maintenance plan')

@section('content')
    <form method="POST" action="{{ $plan->exists ? route('plans.update', $plan) : route('plans.store') }}" class="max-w-3xl space-y-6">
        @csrf
        @if ($plan->exists)
            @method('PATCH')
        @endif

        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="asset_id" class="block text-sm font-medium text-slate-700">Asset</label>
                    <select id="asset_id" name="asset_id" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($assets as $asset)
                            <option value="{{ $asset->id }}" @selected((int) old('asset_id', $plan->asset_id) === $asset->id)>
                                {{ $asset->code }} · {{ $asset->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="code" class="block text-sm font-medium text-slate-700">Plan code</label>
                    <input id="code" name="code" required maxlength="30" value="{{ old('code', $plan->code) }}"
                           class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div class="sm:col-span-2">
                    <label for="title" class="block text-sm font-medium text-slate-700">Task title</label>
                    <input id="title" name="title" required value="{{ old('title', $plan->title) }}"
                           class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div class="sm:col-span-2">
                    <label for="task_description" class="block text-sm font-medium text-slate-700">Task description</label>
                    <textarea id="task_description" name="task_description" rows="3" required
                              class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">{{ old('task_description', $plan->task_description) }}</textarea>
                </div>

                <div>
                    <label for="trigger_type" class="block text-sm font-medium text-slate-700">Trigger type</label>
                    <select id="trigger_type" name="trigger_type" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($triggers as $trigger)
                            <option value="{{ $trigger->value }}" @selected(old('trigger_type', $plan->trigger_type?->value ?? 'calendar') === $trigger->value)>
                                {{ $trigger->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end">
                    <label class="flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $plan->is_active ?? true))
                               class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        Plan is active
                    </label>
                </div>

                <div data-trigger-panel="calendar" class="space-y-5 sm:col-span-2 sm:grid sm:grid-cols-2 sm:gap-5 sm:space-y-0">
                    <div>
                        <label for="interval_days" class="block text-sm font-medium text-slate-700">Calendar interval (days)</label>
                        <input id="interval_days" name="interval_days" type="number" min="1" max="3650"
                               value="{{ old('interval_days', $plan->interval_days) }}"
                               class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="last_completed_on" class="block text-sm font-medium text-slate-700">Last completed on</label>
                        <input id="last_completed_on" name="last_completed_on" type="date"
                               value="{{ old('last_completed_on', $plan->last_completed_on?->toDateString()) }}"
                               class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>

                <div data-trigger-panel="hours" class="space-y-5 sm:col-span-2 sm:grid sm:grid-cols-2 sm:gap-5 sm:space-y-0">
                    <div>
                        <label for="interval_hours" class="block text-sm font-medium text-slate-700">Running-hour interval (h)</label>
                        <input id="interval_hours" name="interval_hours" type="number" step="0.01" min="0.01"
                               value="{{ old('interval_hours', $plan->interval_hours) }}"
                               class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="last_completed_hours" class="block text-sm font-medium text-slate-700">Last completed hours</label>
                        <input id="last_completed_hours" name="last_completed_hours" type="number" step="0.01" min="0"
                               value="{{ old('last_completed_hours', $plan->last_completed_hours) }}"
                               class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <button type="submit" class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
                {{ $plan->exists ? 'Save changes' : 'Create plan' }}
            </button>
            <a href="{{ $plan->exists ? route('plans.show', $plan) : route('plans.index') }}" class="text-sm text-slate-600 hover:underline">Cancel</a>
        </div>
    </form>

    <script>
        (function () {
            const trigger = document.getElementById('trigger_type');
            const calendar = document.querySelector('[data-trigger-panel="calendar"]');
            const hours = document.querySelector('[data-trigger-panel="hours"]');

            function sync() {
                const value = trigger.value;
                calendar.hidden = value === 'running_hours';
                hours.hidden = value === 'calendar';
            }

            trigger.addEventListener('change', sync);
            sync();
        })();
    </script>
@endsection
