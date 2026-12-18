@extends('layouts.app')

@section('title', $asset->exists ? 'Edit '.$asset->code : 'New asset')

@section('content')
    <form method="POST" action="{{ $asset->exists ? route('assets.update', $asset) : route('assets.store') }}" class="max-w-3xl space-y-6">
        @csrf
        @if ($asset->exists)
            @method('PATCH')
        @endif

        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="vessel_id" class="block text-sm font-medium text-slate-700">Vessel</label>
                    <select id="vessel_id" name="vessel_id" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($vessels as $vessel)
                            <option value="{{ $vessel->id }}" @selected((int) old('vessel_id', $asset->vessel_id) === $vessel->id)>
                                {{ $vessel->code }} · {{ $vessel->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="code" class="block text-sm font-medium text-slate-700">Asset code</label>
                    <input id="code" name="code" required maxlength="20" value="{{ old('code', $asset->code) }}"
                           class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="subsystem" class="block text-sm font-medium text-slate-700">Ship system</label>
                    <input id="subsystem" name="subsystem" required value="{{ old('subsystem', $asset->subsystem) }}"
                           class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div class="sm:col-span-2">
                    <label for="name" class="block text-sm font-medium text-slate-700">Asset name</label>
                    <input id="name" name="name" required value="{{ old('name', $asset->name) }}"
                           class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div class="sm:col-span-2">
                    <label for="location" class="block text-sm font-medium text-slate-700">Location</label>
                    <input id="location" name="location" value="{{ old('location', $asset->location) }}"
                           class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="criticality" class="block text-sm font-medium text-slate-700">Criticality</label>
                    <select id="criticality" name="criticality" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        @foreach (['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'critical' => 'Critical'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('criticality', $asset->criticality?->value ?? 'medium') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="service_status" class="block text-sm font-medium text-slate-700">Service status</label>
                    <select id="service_status" name="service_status" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(old('service_status', $asset->service_status?->value ?? 'in_service') === $status->value)>
                                {{ $status->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <label class="flex items-center gap-2 text-sm text-slate-700 sm:col-span-2">
                    <input type="checkbox" name="has_running_hour_meter" value="1"
                           @checked(old('has_running_hour_meter', $asset->has_running_hour_meter ?? true))
                           class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    Asset has a running-hour meter
                </label>
                <p class="text-xs text-slate-500 sm:col-span-2">Cannot be removed while meter readings or running-hour/dual-trigger maintenance plans exist for this asset.</p>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <button type="submit" class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
                {{ $asset->exists ? 'Save changes' : 'Create asset' }}
            </button>
            <a href="{{ $asset->exists ? route('assets.show', $asset) : route('assets.index') }}" class="text-sm text-slate-600 hover:underline">Cancel</a>
        </div>
    </form>
@endsection
