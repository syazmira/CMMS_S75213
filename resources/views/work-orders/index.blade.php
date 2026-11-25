@extends('layouts.app')

@section('title', 'Work orders')

@section('content')
    <div class="mb-5 flex flex-wrap gap-2 text-sm">
        <a href="{{ route('work-orders.index') }}" class="rounded-md border px-3 py-1.5 {{ blank($stateFilter) ? 'border-emerald-700 bg-emerald-50 text-emerald-800' : 'border-slate-300 hover:bg-slate-50' }}">All</a>
        @foreach ($states as $state)
            <a href="{{ route('work-orders.index', ['state' => $state->value]) }}"
               class="rounded-md border px-3 py-1.5 {{ $stateFilter === $state->value ? 'border-emerald-700 bg-emerald-50 text-emerald-800' : 'border-slate-300 hover:bg-slate-50' }}">
                {{ $state->label() }}
            </a>
        @endforeach
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Work order</th>
                        <th class="px-5 py-3">Asset / plan</th>
                        <th class="px-5 py-3">State</th>
                        <th class="px-5 py-3">Assigned to</th>
                        <th class="px-5 py-3">Completed</th>
                        <th class="px-5 py-3">Closed</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($workOrders as $order)
                        <tr>
                            <td class="px-5 py-3">
                                <a href="{{ route('work-orders.show', $order) }}" class="font-medium text-emerald-800 hover:underline">WO-{{ $order->id }}</a>
                            </td>
                            <td class="px-5 py-3">
                                <p class="font-medium">{{ $order->maintenancePlan->asset->code }}</p>
                                <p class="text-xs text-slate-500">{{ $order->maintenancePlan->title }}</p>
                            </td>
                            <td class="px-5 py-3">
                                <x-badge :tone="$order->state->value === 'closed' ? 'emerald' : ($order->state->value === 'submitted' ? 'indigo' : 'amber')">
                                    {{ $order->state->label() }}
                                </x-badge>
                            </td>
                            <td class="px-5 py-3">{{ $order->assignedTo?->name ?? 'Unassigned' }}</td>
                            <td class="px-5 py-3 text-xs text-slate-600">{{ $order->completed_on?->toDateString() ?? '—' }}</td>
                            <td class="px-5 py-3 text-xs text-slate-600">{{ $order->closed_at?->format('d M Y H:i') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-sm text-slate-500">No work orders match this view.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($workOrders->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">
                {{ $workOrders->links() }}
            </div>
        @endif
    </div>
@endsection
