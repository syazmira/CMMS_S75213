@extends('layouts.app')

@section('title', 'Assets')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-600">Ten synthetic assets across propulsion, electrical, steering and auxiliary systems.</p>
        @if (auth()->user()->isChiefEngineer())
            <a href="{{ route('assets.create') }}" class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
                New asset
            </a>
        @endif
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Asset</th>
                        <th class="px-5 py-3">System</th>
                        <th class="px-5 py-3">Criticality</th>
                        <th class="px-5 py-3">Current hours</th>
                        <th class="px-5 py-3">Plans</th>
                        <th class="px-5 py-3">Worst status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($assets as $asset)
                        @php
                            $statuses = $asset->maintenancePlans->map(fn ($plan) => $dueByPlan[$plan->id]->status);
                            $worst = $statuses->sortByDesc(fn ($status) => match ($status->value) {
                                'overdue' => 3, 'due' => 2, 'incomplete' => 1, default => 0,
                            })->first();
                        @endphp
                        <tr>
                            <td class="px-5 py-3">
                                <a href="{{ route('assets.show', $asset) }}" class="font-medium text-emerald-800 hover:underline">{{ $asset->code }}</a>
                                <p class="text-xs text-slate-500">{{ $asset->name }}</p>
                            </td>
                            <td class="px-5 py-3">{{ $asset->subsystem }}</td>
                            <td class="px-5 py-3">
                                <x-badge :tone="$asset->criticality->value === 'critical' ? 'rose' : 'slate'">{{ $asset->criticality->label() }}</x-badge>
                            </td>
                            <td class="px-5 py-3">
                                @if ($asset->has_running_hour_meter)
                                    {{ $asset->latestMeterReading?->reading_hours ?? 'No reading' }} h
                                @else
                                    <span class="text-slate-400">No meter</span>
                                @endif
                            </td>
                            <td class="px-5 py-3">{{ $asset->maintenancePlans->count() }}</td>
                            <td class="px-5 py-3">
                                @if ($worst)
                                    <x-due-status :status="$worst" />
                                @else
                                    <span class="text-slate-400">No plans</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
