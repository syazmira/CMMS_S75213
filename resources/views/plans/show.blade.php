@extends('layouts.app')

@section('title', $plan->code.' · '.$plan->title)

@section('content')
    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-sm text-slate-500">
                <a href="{{ route('assets.show', $plan->asset) }}" class="hover:underline">{{ $plan->asset->code }} · {{ $plan->asset->name }}</a>
            </p>
            <h2 class="text-xl font-semibold text-slate-900">{{ $plan->title }}</h2>
            <p class="mt-1 max-w-3xl text-sm text-slate-600">{{ $plan->task_description }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-due-status :status="$result->status" />
            @if (auth()->user()->isChiefEngineer())
                <a href="{{ route('plans.edit', $plan) }}" class="rounded-md border border-slate-300 px-3 py-1.5 text-sm hover:bg-slate-50">Edit plan</a>
            @endif
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-2">
            <h3 class="font-semibold text-slate-900">Schedule calculation</h3>
            <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-xs uppercase tracking-wide text-slate-500">Trigger</dt>
                    <dd class="mt-1 font-medium">{{ $plan->trigger_type->label() }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-slate-500">Caused by</dt>
                    <dd class="mt-1 font-medium">{{ $result->triggerLabel() }}</dd>
                </div>

                @if ($plan->interval_days !== null)
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Calendar interval</dt>
                        <dd class="mt-1 font-medium">{{ $plan->interval_days }} days</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Calendar due date</dt>
                        <dd class="mt-1 font-medium">{{ $result->calendarDueDate?->toDateString() ?? '—' }}</dd>
                    </div>
                @endif

                @if ($plan->interval_hours !== null)
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Running-hour interval</dt>
                        <dd class="mt-1 font-medium">{{ $plan->interval_hours }} h</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Hours due at</dt>
                        <dd class="mt-1 font-medium">{{ $result->hoursDueAt ?? '—' }} h</dd>
                    </div>
                @endif

                <div>
                    <dt class="text-xs uppercase tracking-wide text-slate-500">Last completed on</dt>
                    <dd class="mt-1 font-medium">{{ $plan->last_completed_on?->toDateString() ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-slate-500">Last completed hours</dt>
                    <dd class="mt-1 font-medium">{{ $plan->last_completed_hours ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-slate-500">Current hours</dt>
                    <dd class="mt-1 font-medium">{{ $result->currentHours ?? 'No reading' }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-slate-500">Data source</dt>
                    <dd class="mt-1 font-medium">{{ $plan->source_label }}</dd>
                </div>
            </dl>

            <div class="mt-5 rounded-lg bg-slate-50 px-4 py-3 text-sm text-slate-700">
                {{ $result->reason() }}
            </div>
        </section>

        <section class="space-y-6">
            @if (auth()->user()->isChiefEngineer())
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="font-semibold text-slate-900">Create work order</h3>
                    <p class="mt-1 text-xs text-slate-500">Only one active work order is allowed per plan.</p>

                    <form method="POST" action="{{ route('work-orders.store') }}" class="mt-4 space-y-4">
                        @csrf
                        <input type="hidden" name="maintenance_plan_id" value="{{ $plan->id }}">

                        <div>
                            <label for="assigned_to_id" class="block text-sm font-medium text-slate-700">Assign to</label>
                            <select id="assigned_to_id" name="assigned_to_id" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                                <option value="">Unassigned</option>
                                @foreach ($technicians as $technician)
                                    <option value="{{ $technician->id }}" @selected((int) old('assigned_to_id') === $technician->id)>
                                        {{ $technician->name }} ({{ $technician->role->label() }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <button type="submit" class="w-full rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
                            Create work order
                        </button>
                    </form>
                </div>
            @endif

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="font-semibold text-slate-900">Plan status</h3>
                <p class="mt-2 text-sm text-slate-600">
                    Active: <strong>{{ $plan->is_active ? 'Yes' : 'No' }}</strong><br>
                    Work orders: <strong>{{ $workOrders->count() }}</strong>
                </p>
                <a href="{{ route('reports.plans') }}" class="mt-3 inline-block text-sm font-medium text-emerald-700 hover:underline">Export plans CSV</a>
            </div>
        </section>
    </div>

    <section class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4">
            <h3 class="font-semibold text-slate-900">Work order history</h3>
        </div>
        @if ($workOrders->isEmpty())
            <p class="px-5 py-8 text-sm text-slate-500">No work orders have been raised for this plan.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Work order</th>
                            <th class="px-5 py-3">State</th>
                            <th class="px-5 py-3">Assigned to</th>
                            <th class="px-5 py-3">Completed</th>
                            <th class="px-5 py-3">Closed</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($workOrders as $order)
                            <tr>
                                <td class="px-5 py-3">
                                    <a href="{{ route('work-orders.show', $order) }}" class="font-medium text-emerald-800 hover:underline">WO-{{ $order->id }}</a>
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
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
