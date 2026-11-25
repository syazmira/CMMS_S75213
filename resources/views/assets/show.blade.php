@extends('layouts.app')

@section('title', $asset->code.' · '.$asset->name)

@section('content')
    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-sm text-slate-500">{{ $asset->vessel->name }} · {{ $asset->subsystem }}</p>
            <h2 class="text-xl font-semibold text-slate-900">{{ $asset->name }}</h2>
            <p class="text-sm text-slate-600">{{ $asset->location ?? 'Location not recorded' }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <x-badge :tone="$asset->criticality->value === 'critical' ? 'rose' : 'slate'">{{ $asset->criticality->label() }}</x-badge>
            <x-badge tone="sky">{{ $asset->service_status->label() }}</x-badge>
            @if (auth()->user()->isChiefEngineer())
                <a href="{{ route('assets.edit', $asset) }}" class="rounded-md border border-slate-300 px-3 py-1.5 text-sm hover:bg-slate-50">Edit asset</a>
            @endif
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <section class="xl:col-span-2">
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <h3 class="font-semibold text-slate-900">Maintenance plans</h3>
                    <span class="text-sm text-slate-500">{{ $plans->count() }} plan(s)</span>
                </div>
                @if ($plans->isEmpty())
                    <p class="px-5 py-8 text-sm text-slate-500">No maintenance plans are defined for this asset.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-5 py-3">Plan</th>
                                    <th class="px-5 py-3">Trigger</th>
                                    <th class="px-5 py-3">Baseline</th>
                                    <th class="px-5 py-3">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($plans as $plan)
                                    @php $result = $dueByPlan[$plan->id]; @endphp
                                    <tr>
                                        <td class="px-5 py-3">
                                            <a href="{{ route('plans.show', $plan) }}" class="font-medium text-emerald-800 hover:underline">{{ $plan->code }}</a>
                                            <p class="text-xs text-slate-500">{{ $plan->title }}</p>
                                        </td>
                                        <td class="px-5 py-3">{{ $plan->trigger_type->label() }}</td>
                                        <td class="px-5 py-3 text-xs text-slate-600">
                                            @if ($plan->last_completed_on)
                                                <p>Date: {{ $plan->last_completed_on->toDateString() }}</p>
                                            @endif
                                            @if ($plan->last_completed_hours !== null)
                                                <p>Hours: {{ $plan->last_completed_hours }} h</p>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3">
                                            <x-due-status :status="$result->status" />
                                            <p class="mt-1 text-xs text-slate-500">{{ $result->triggerLabel() }}</p>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>

        <section class="space-y-6">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="font-semibold text-slate-900">Running hours</h3>
                @if ($asset->has_running_hour_meter)
                    <p class="mt-2 text-3xl font-bold">{{ $asset->latestMeterReading?->reading_hours ?? '—' }} <span class="text-base font-normal text-slate-500">h</span></p>
                    <p class="text-xs text-slate-500">
                        Latest reading:
                        {{ $asset->latestMeterReading?->recorded_at?->format('d M Y H:i') ?? 'none recorded' }}
                    </p>
                @else
                    <p class="mt-2 text-sm text-slate-500">This asset does not have a running-hour meter.</p>
                @endif
            </div>

            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h3 class="font-semibold text-slate-900">Recent readings</h3>
                </div>
                <ul class="divide-y divide-slate-100">
                    @forelse ($asset->meterReadings as $reading)
                        <li class="flex items-center justify-between px-5 py-3 text-sm">
                            <div>
                                <p class="font-medium">{{ $reading->reading_hours }} h</p>
                                <p class="text-xs text-slate-500">{{ $reading->recordedBy?->name }} · {{ $reading->recorded_at?->format('d M Y H:i') }}</p>
                            </div>
                        </li>
                    @empty
                        <li class="px-5 py-6 text-sm text-slate-500">No meter readings recorded.</li>
                    @endforelse
                </ul>
            </div>
        </section>
    </div>
@endsection
