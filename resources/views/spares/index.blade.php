@extends('layouts.app')

@section('title', 'Spares')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3 text-sm">
        <div class="flex gap-2">
            <a href="{{ route('spares.index') }}" class="rounded-md border px-3 py-1.5 {{ $lowStockOnly ? 'border-slate-300 hover:bg-slate-50' : 'border-emerald-700 bg-emerald-50 text-emerald-800' }}">All items</a>
            <a href="{{ route('spares.index', ['low_stock' => 1]) }}" class="rounded-md border px-3 py-1.5 {{ $lowStockOnly ? 'border-emerald-700 bg-emerald-50 text-emerald-800' : 'border-slate-300 hover:bg-slate-50' }}">Low stock only</a>
        </div>
        <a href="{{ route('reports.spares') }}" class="font-medium text-emerald-700 hover:underline">Export spares CSV</a>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Spare</th>
                        <th class="px-5 py-3">Quantity</th>
                        <th class="px-5 py-3">Reorder level</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($spares as $spare)
                        <tr>
                            <td class="px-5 py-3">
                                <a href="{{ route('spares.show', $spare) }}" class="font-medium text-emerald-800 hover:underline">{{ $spare->code }}</a>
                                <p class="text-xs text-slate-500">{{ $spare->description }}</p>
                            </td>
                            <td class="px-5 py-3">{{ $spare->quantity }} {{ $spare->stock_unit }}</td>
                            <td class="px-5 py-3">{{ $spare->reorder_level }} {{ $spare->stock_unit }}</td>
                            <td class="px-5 py-3">
                                @if ($spare->isOutOfStock())
                                    <x-badge tone="rose">Out of stock</x-badge>
                                @elseif ($spare->isLowStock())
                                    <x-badge tone="amber">Low stock</x-badge>
                                @else
                                    <x-badge tone="emerald">In stock</x-badge>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-8 text-center text-sm text-slate-500">No spare items match this filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
