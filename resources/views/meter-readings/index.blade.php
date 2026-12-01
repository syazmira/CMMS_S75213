@extends('layouts.app')

@section('title', 'Meter readings')

@section('content')
    <div class="grid gap-6 xl:grid-cols-3">
        <section class="xl:col-span-2">
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="font-semibold text-slate-900">Running-hour meters</h2>
                    <p class="text-sm text-slate-500">Cumulative hours drive the running-hour and dual-trigger due checks.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Asset</th>
                                <th class="px-5 py-3">Latest reading</th>
                                <th class="px-5 py-3">Recorded</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($assets as $asset)
                                <tr>
                                    <td class="px-5 py-3">
                                        <a href="{{ route('assets.show', $asset) }}" class="font-medium text-emerald-800 hover:underline">{{ $asset->code }}</a>
                                        <p class="text-xs text-slate-500">{{ $asset->name }}</p>
                                    </td>
                                    <td class="px-5 py-3">
                                        @if ($asset->latestMeterReading)
                                            {{ $asset->latestMeterReading->reading_hours }} h
                                        @else
                                            <x-badge tone="sky">No reading</x-badge>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-xs text-slate-600">
                                        {{ $asset->latestMeterReading?->recorded_at?->format('d M Y H:i') ?? '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="font-semibold text-slate-900">Recent readings</h2>
                </div>
                <ul class="divide-y divide-slate-100">
                    @forelse ($recentReadings as $reading)
                        <li class="flex flex-wrap items-center justify-between gap-2 px-5 py-3 text-sm">
                            <div>
                                <p class="font-medium">{{ $reading->asset->code }} · {{ $reading->reading_hours }} h</p>
                                <p class="text-xs text-slate-500">{{ $reading->recordedBy?->name }} · {{ $reading->recorded_at?->format('d M Y H:i') }}</p>
                            </div>
                            @if ($reading->note)
                                <p class="text-xs text-slate-500">{{ $reading->note }}</p>
                            @endif
                        </li>
                    @empty
                        <li class="px-5 py-6 text-sm text-slate-500">No readings recorded.</li>
                    @endforelse
                </ul>
            </div>
        </section>

        <section>
            @can('create', \App\Models\MeterReading::class)
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="font-semibold text-slate-900">Record a reading</h2>
                    <p class="mt-1 text-xs text-slate-500">Readings cannot decrease unless the Chief Engineer records an explained correction.</p>

                    <form method="POST" action="{{ route('meter-readings.store') }}" class="mt-4 space-y-4">
                        @csrf
                        <div>
                            <label for="asset_id" class="block text-sm font-medium text-slate-700">Asset</label>
                            <select id="asset_id" name="asset_id" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                                @foreach ($assets as $asset)
                                    <option value="{{ $asset->id }}" @selected((int) old('asset_id') === $asset->id)>
                                        {{ $asset->code }} · {{ $asset->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="reading_hours" class="block text-sm font-medium text-slate-700">Running hours</label>
                            <input id="reading_hours" name="reading_hours" type="number" step="0.01" min="0" required
                                   value="{{ old('reading_hours') }}"
                                   class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        </div>

                        <div>
                            <label for="recorded_at" class="block text-sm font-medium text-slate-700">Recorded at</label>
                            <input id="recorded_at" name="recorded_at" type="datetime-local" required
                                   value="{{ old('recorded_at', now()->format('Y-m-d\TH:i')) }}"
                                   class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        </div>

                        <div>
                            <label for="note" class="block text-sm font-medium text-slate-700">Note</label>
                            <input id="note" name="note" maxlength="255" value="{{ old('note') }}"
                                   class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        </div>

                        <button type="submit" class="w-full rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
                            Save reading
                        </button>
                    </form>
                </div>
            @else
                <div class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-600 shadow-sm">
                    Viewer accounts are read-only. Meter readings are recorded by the Chief Engineer or a technician.
                </div>
            @endcan
        </section>
    </div>
@endsection
