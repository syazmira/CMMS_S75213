@extends('layouts.app')

@section('title', 'Maintenance plans')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2 text-sm">
            <a href="{{ route('plans.index') }}" class="rounded-md border px-3 py-1.5 {{ blank($statusFilter) ? 'border-emerald-700 bg-emerald-50 text-emerald-800' : 'border-slate-300 hover:bg-slate-50' }}">All</a>
            @foreach (['overdue' => 'Overdue', 'due' => 'Due', 'incomplete' => 'Incomplete', 'not_due' => 'Not due'] as $value => $label)
                <a href="{{ route('plans.index', ['status' => $value]) }}" class="rounded-md border px-3 py-1.5 {{ $statusFilter === $value ? 'border-emerald-700 bg-emerald-50 text-emerald-800' : 'border-slate-300 hover:bg-slate-50' }}">{{ $label }}</a>
            @endforeach
        </div>

        @if (auth()->user()->isChiefEngineer())
            <a href="{{ route('plans.create') }}" class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">New plan</a>
        @endif
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Plan</th>
                        <th class="px-5 py-3">Asset</th>
                        <th class="px-5 py-3">Trigger</th>
                        <th class="px-5 py-3">Due at</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Reason</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($plans as $plan)
                        @php $result = $results[$plan->id]; @endphp
                        <tr>
                            <td class="px-5 py-3">
                                <a href="{{ route('plans.show', $plan) }}" class="font-medium text-emerald-800 hover:underline">{{ $plan->code }}</a>
                                <p class="text-xs text-slate-500">{{ $plan->title }}</p>
                            </td>
                            <td class="px-5 py-3">
                                <p class="font-medium">{{ $plan->asset->code }}</p>
                                <p class="text-xs text-slate-500">{{ $plan->asset->name }}</p>
                            </td>
                            <td class="px-5 py-3">{{ $plan->trigger_type->label() }}</td>
                            <td class="px-5 py-3 text-xs text-slate-600">
                                @if ($result->calendarDueDate)
                                    <p>Calendar: {{ $result->calendarDueDate->toDateString() }}</p>
                                @endif
                                @if ($result->hoursDueAt !== null)
                                    <p>Hours: {{ $result->hoursDueAt }} h</p>
                                @endif
                                @if ($result->currentHours !== null)
                                    <p>Current: {{ $result->currentHours }} h</p>
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                <x-due-status :status="$result->status" />
                                <p class="mt-1 text-xs text-slate-500">{{ $result->triggerLabel() }}</p>
                            </td>
                            <td class="px-5 py-3 text-xs text-slate-600">{{ $result->reason() }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-sm text-slate-500">No plans match this filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <p class="mt-4 text-xs text-slate-500">
        Equality counts as due. A dual-trigger plan is due when either trigger is reached and is counted once.
    </p>
@endsection
