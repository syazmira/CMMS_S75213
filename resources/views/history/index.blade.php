@extends('layouts.app')

@section('title', 'Closed work-order history')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-600">Closed work orders are retained as permanent maintenance history.</p>
        <a href="{{ route('reports.history') }}" class="text-sm font-medium text-emerald-700 hover:underline">Export history CSV</a>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Work order</th>
                        <th class="px-5 py-3">Asset / task</th>
                        <th class="px-5 py-3">Completed</th>
                        <th class="px-5 py-3">Hours</th>
                        <th class="px-5 py-3">Approved by</th>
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
                            <td class="px-5 py-3 text-xs text-slate-600">{{ $order->completed_on?->toDateString() }}</td>
                            <td class="px-5 py-3">{{ $order->completed_hours ?? '—' }}</td>
                            <td class="px-5 py-3">{{ $order->approvedBy?->name ?? '—' }}</td>
                            <td class="px-5 py-3 text-xs text-slate-600">{{ $order->closed_at?->format('d M Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-sm text-slate-500">No closed work orders yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($workOrders->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $workOrders->links() }}</div>
        @endif
    </div>
@endsection
