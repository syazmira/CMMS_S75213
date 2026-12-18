@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $cards = [
            ['label' => 'Overdue', 'value' => $summary['overdue'], 'tone' => 'rose', 'hint' => 'Past the due threshold'],
            ['label' => 'Due now', 'value' => $summary['due'], 'tone' => 'amber', 'hint' => 'Reached the threshold'],
            ['label' => 'Incomplete checks', 'value' => $summary['incomplete'], 'tone' => 'sky', 'hint' => 'Missing meter reading'],
            ['label' => 'Active work orders', 'value' => $summary['work_orders']['open'] + $summary['work_orders']['in_progress'] + $summary['work_orders']['submitted'], 'tone' => 'indigo', 'hint' => 'Open, in progress or submitted'],
        ];
    @endphp

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($cards as $card)
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-500">{{ $card['label'] }}</p>
                <p class="mt-2 text-3xl font-bold text-slate-900">{{ $card['value'] }}</p>
                <div class="mt-3">
                    <x-badge :tone="$card['tone']">{{ $card['hint'] }}</x-badge>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <section class="min-w-0 xl:col-span-2">
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                    <div>
                        <h2 class="font-semibold text-slate-900">Plans requiring attention</h2>
                        <p class="text-sm text-slate-500">Calendar, running-hour and dual-trigger plans that are due or overdue.</p>
                    </div>
                    <a href="{{ route('plans.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">All plans</a>
                </div>

                @if (count($summary['due_plans']) === 0)
                    <p class="px-5 py-8 text-sm text-slate-500">No plans are currently due. The schedule is within limits.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-5 py-3">Plan</th>
                                    <th class="px-5 py-3">Asset</th>
                                    <th class="px-5 py-3">Status</th>
                                    <th class="px-5 py-3">Reason</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($summary['due_plans'] as $entry)
                                    <tr>
                                        <td class="px-5 py-3">
                                            <a href="{{ route('plans.show', $entry['plan']) }}" class="font-medium text-emerald-800 hover:underline">
                                                {{ $entry['plan']->code }}
                                            </a>
                                            <p class="text-xs text-slate-500">{{ $entry['plan']->title }}</p>
                                        </td>
                                        <td class="px-5 py-3">
                                            <p class="font-medium">{{ $entry['plan']->asset->code }}</p>
                                            <p class="text-xs text-slate-500">{{ $entry['plan']->asset->name }}</p>
                                        </td>
                                        <td class="px-5 py-3">
                                            <x-due-status :status="$entry['result']->status" />
                                            <p class="mt-1 text-xs text-slate-500">{{ $entry['result']->triggerLabel() }}</p>
                                        </td>
                                        <td class="px-5 py-3 text-xs text-slate-600">{{ $entry['result']->reason() }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                    <h2 class="font-semibold text-slate-900">Work order status</h2>
                    <a href="{{ route('work-orders.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">View work orders</a>
                </div>
                <dl class="grid grid-cols-2 gap-px bg-slate-200 sm:grid-cols-4">
                    @foreach (['open' => 'Open', 'in_progress' => 'In progress', 'submitted' => 'Submitted', 'closed' => 'Closed'] as $key => $label)
                        <div class="bg-white px-5 py-4">
                            <dt class="text-xs uppercase tracking-wide text-slate-500">{{ $label }}</dt>
                            <dd class="mt-1 text-2xl font-semibold text-slate-900">{{ $summary['work_orders'][$key] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </section>

        <section class="min-w-0 space-y-6">
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="font-semibold text-slate-900">Low stock</h2>
                    <p class="text-sm text-slate-500">At or below the reorder level.</p>
                </div>
                @if ($summary['low_stock']->isEmpty())
                    <p class="px-5 py-6 text-sm text-slate-500">All spare items are above their reorder levels.</p>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($summary['low_stock'] as $item)
                            <li class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                                <div>
                                    <a href="{{ route('spares.show', $item) }}" class="font-medium text-emerald-800 hover:underline">{{ $item->code }}</a>
                                    <p class="text-xs text-slate-500">{{ $item->description }}</p>
                                </div>
                                <x-badge :tone="$item->isOutOfStock() ? 'rose' : 'amber'">
                                    {{ $item->quantity }} {{ $item->stock_unit }}
                                </x-badge>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            @if (auth()->user()->isChiefEngineer())
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="font-semibold text-slate-900">Recent activity</h2>
                    </div>
                    <ul class="divide-y divide-slate-100">
                        @forelse ($recentEvents as $event)
                            <li class="px-5 py-3 text-sm">
                                <p class="font-medium text-slate-800">{{ $event->action }}</p>
                                <p class="text-xs text-slate-500">
                                    {{ $event->actor?->name ?? 'System' }} · {{ $event->created_at?->format('d M Y H:i') }}
                                </p>
                            </li>
                        @empty
                            <li class="px-5 py-6 text-sm text-slate-500">No audit events recorded yet.</li>
                        @endforelse
                    </ul>
                </div>
            @endif

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="font-semibold text-slate-900">Exports</h2>
                <div class="mt-3 flex flex-wrap gap-2 text-sm">
                    <a class="rounded-md border border-slate-300 px-3 py-1.5 hover:bg-slate-50" href="{{ route('reports.plans') }}">Plans CSV</a>
                    <a class="rounded-md border border-slate-300 px-3 py-1.5 hover:bg-slate-50" href="{{ route('reports.work-orders') }}">Work orders CSV</a>
                    <a class="rounded-md border border-slate-300 px-3 py-1.5 hover:bg-slate-50" href="{{ route('reports.spares') }}">Spares CSV</a>
                    <a class="rounded-md border border-slate-300 px-3 py-1.5 hover:bg-slate-50" href="{{ route('reports.history') }}">History CSV</a>
                </div>
            </div>
        </section>
    </div>
@endsection
