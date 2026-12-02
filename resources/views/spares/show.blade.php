@extends('layouts.app')

@section('title', $spareItem->code.' · '.$spareItem->description)

@section('content')
    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-sm text-slate-500">Spare item</p>
            <h2 class="text-xl font-semibold text-slate-900">{{ $spareItem->description }}</h2>
            <p class="text-sm text-slate-600">Reorder level {{ $spareItem->reorder_level }} {{ $spareItem->stock_unit }}</p>
        </div>
        <div class="text-right">
            <p class="text-3xl font-bold">{{ $spareItem->quantity }} <span class="text-base font-normal text-slate-500">{{ $spareItem->stock_unit }}</span></p>
            @if ($spareItem->isOutOfStock())
                <x-badge tone="rose">Out of stock</x-badge>
            @elseif ($spareItem->isLowStock())
                <x-badge tone="amber">Low stock</x-badge>
            @else
                <x-badge tone="emerald">In stock</x-badge>
            @endif
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm xl:col-span-2">
            <div class="border-b border-slate-200 px-5 py-4">
                <h3 class="font-semibold text-slate-900">Movement history</h3>
            </div>
            @if ($movements->isEmpty())
                <p class="px-5 py-8 text-sm text-slate-500">No stock movements recorded.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3">When</th>
                                <th class="px-5 py-3">Type</th>
                                <th class="px-5 py-3">Change</th>
                                <th class="px-5 py-3">Actor</th>
                                <th class="px-5 py-3">Reference</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($movements as $movement)
                                <tr>
                                    <td class="px-5 py-3 text-xs text-slate-600">{{ $movement->occurred_at?->format('d M Y H:i') }}</td>
                                    <td class="px-5 py-3">{{ $movement->movement_type->label() }}</td>
                                    <td class="px-5 py-3 font-medium {{ bccomp((string) $movement->quantity_delta, '0', 2) < 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                                        {{ $movement->quantity_delta }}
                                    </td>
                                    <td class="px-5 py-3">{{ $movement->actor?->name }}</td>
                                    <td class="px-5 py-3 text-xs text-slate-600">
                                        @if ($movement->workOrder)
                                            <a href="{{ route('work-orders.show', $movement->workOrder) }}" class="text-emerald-800 hover:underline">
                                                WO-{{ $movement->workOrder->id }}
                                            </a>
                                        @else
                                            {{ $movement->note ?? '—' }}
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($movements->hasPages())
                    <div class="border-t border-slate-200 px-5 py-3">{{ $movements->links() }}</div>
                @endif
            @endif
        </section>

        <section class="space-y-6">
            @unless (auth()->user()->isViewer() || auth()->user()->isSupervisor())
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="font-semibold text-slate-900">Issue to a work order</h3>
                    @if ($activeWorkOrders->isEmpty())
                        <p class="mt-2 text-sm text-slate-500">There are no active work orders available to you.</p>
                    @else
                        <form method="POST" action="{{ route('spares.issue', $spareItem) }}" class="mt-4 space-y-4">
                            @csrf
                            <input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}">
                            <div>
                                <label for="work_order_id" class="block text-sm font-medium text-slate-700">Work order</label>
                                <select id="work_order_id" name="work_order_id" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                                    @foreach ($activeWorkOrders as $order)
                                        <option value="{{ $order->id }}">
                                            WO-{{ $order->id }} · {{ $order->maintenancePlan->asset->code }} · {{ $order->state->label() }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="quantity" class="block text-sm font-medium text-slate-700">Quantity</label>
                                <input id="quantity" name="quantity" type="number" step="0.01" min="0.01" required value="{{ old('quantity', 1) }}"
                                       class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label for="note" class="block text-sm font-medium text-slate-700">Note</label>
                                <input id="note" name="note" maxlength="255" value="{{ old('note') }}"
                                       class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <button type="submit" class="w-full rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
                                Issue spare
                            </button>
                        </form>
                    @endif
                </div>
            @endunless

            @can('manage', $spareItem)
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="font-semibold text-slate-900">Record a receipt</h3>
                    <form method="POST" action="{{ route('spares.receive', $spareItem) }}" class="mt-3 space-y-3">
                        @csrf
                        <input name="quantity" type="number" step="0.01" min="0.01" required placeholder="Quantity received"
                               class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <input name="note" maxlength="255" placeholder="Reference or note"
                               class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <button type="submit" class="w-full rounded-md border border-emerald-300 px-4 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-50">
                            Add stock
                        </button>
                    </form>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="font-semibold text-slate-900">Correct stock level</h3>
                    <p class="mt-1 text-xs text-slate-500">Corrections are audited and require a reason.</p>
                    <form method="POST" action="{{ route('spares.correct', $spareItem) }}" class="mt-3 space-y-3">
                        @csrf
                        <input name="quantity" type="number" step="0.01" min="0" required placeholder="Corrected quantity"
                               value="{{ $spareItem->quantity }}"
                               class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <input name="reason" required minlength="5" maxlength="255" placeholder="Reason for correction"
                               class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <button type="submit" class="w-full rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                            Record correction
                        </button>
                    </form>
                </div>
            @endcan
        </section>
    </div>
@endsection
