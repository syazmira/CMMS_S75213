@extends('layouts.app')

@section('title', 'WO-'.$workOrder->id.' · '.$workOrder->maintenancePlan->code)

@section('content')
    @php
        $plan = $workOrder->maintenancePlan;
        $asset = $plan->asset;
        $requiresHours = $plan->trigger_type->usesRunningHours();
        $isActive = $workOrder->isActive();
    @endphp

    <div class="mb-5 flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-sm text-slate-500">
                <a href="{{ route('assets.show', $asset) }}" class="hover:underline">{{ $asset->code }} · {{ $asset->name }}</a>
                ·
                <a href="{{ route('plans.show', $plan) }}" class="hover:underline">{{ $plan->code }}</a>
            </p>
            <h2 class="text-xl font-semibold text-slate-900">{{ $plan->title }}</h2>
            <p class="mt-1 text-sm text-slate-600">{{ $plan->task_description }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-badge :tone="$workOrder->state->value === 'closed' ? 'emerald' : ($workOrder->state->value === 'submitted' ? 'indigo' : 'amber')">
                {{ $workOrder->state->label() }}
            </x-badge>
            <x-badge tone="slate">{{ $plan->trigger_type->label() }}</x-badge>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <section class="space-y-6 xl:col-span-2">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="font-semibold text-slate-900">Status and completion</h3>
                <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Assigned to</dt>
                        <dd class="mt-1 font-medium">{{ $workOrder->assignedTo?->name ?? 'Unassigned' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Created by</dt>
                        <dd class="mt-1 font-medium">{{ $workOrder->createdBy?->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Started</dt>
                        <dd class="mt-1 font-medium">
                            {{ $workOrder->started_at?->format('d M Y H:i') ?? '—' }}
                            @if ($workOrder->startedBy)
                                <span class="block text-xs text-slate-500">by {{ $workOrder->startedBy->name }}</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Submitted</dt>
                        <dd class="mt-1 font-medium">
                            {{ $workOrder->submitted_at?->format('d M Y H:i') ?? '—' }}
                            @if ($workOrder->submittedBy)
                                <span class="block text-xs text-slate-500">by {{ $workOrder->submittedBy->name }}</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Completed on</dt>
                        <dd class="mt-1 font-medium">{{ $workOrder->completed_on?->toDateString() ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Completed hours</dt>
                        <dd class="mt-1 font-medium">{{ $workOrder->completed_hours ?? '—' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Completion evidence</dt>
                        <dd class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $workOrder->completion_evidence ?? '—' }}</dd>
                    </div>
                    @if ($workOrder->return_reason)
                        <div class="sm:col-span-2">
                            <dt class="text-xs uppercase tracking-wide text-rose-600">Last return reason</dt>
                            <dd class="mt-1 text-sm text-rose-800">{{ $workOrder->return_reason }}</dd>
                        </div>
                    @endif
                    @if ($workOrder->closed_at)
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-slate-500">Closed at</dt>
                            <dd class="mt-1 font-medium">{{ $workOrder->closed_at->format('d M Y H:i') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-slate-500">Approved by</dt>
                            <dd class="mt-1 font-medium">{{ $workOrder->approvedBy?->name ?? '—' }}</dd>
                        </div>
                    @endif
                </dl>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="font-semibold text-slate-900">Actions</h3>

                @can('assign', $workOrder)
                    <div class="mt-4 rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <p class="text-sm font-medium text-slate-700">
                            Assigned to: {{ $workOrder->assignedTo?->name ?? 'Unassigned' }}
                        </p>
                        <form method="POST" action="{{ route('work-orders.assign', $workOrder) }}" class="mt-3 space-y-3">
                            @csrf
                            @method('PATCH')
                            <div>
                                <label for="assigned_to_id" class="block text-sm font-medium text-slate-700">Reassign to</label>
                                <select id="assigned_to_id" name="assigned_to_id" required
                                        class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                                    <option value="">Choose a technician…</option>
                                    @foreach ($assignableTechnicians as $technician)
                                        <option value="{{ $technician->getKey() }}" @selected($workOrder->assigned_to_id === $technician->getKey())>
                                            {{ $technician->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('assigned_to_id')
                                    <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <button type="submit" class="rounded-md border border-indigo-300 px-4 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">
                                Assign work order
                            </button>
                        </form>
                    </div>
                @endcan

                @if ($workOrder->state->value === 'open')
                    @can('start', $workOrder)
                        <form method="POST" action="{{ route('work-orders.start', $workOrder) }}" class="mt-4">
                            @csrf
                            <button type="submit" class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
                                Start work
                            </button>
                        </form>
                    @else
                        <p class="mt-3 text-sm text-slate-500">This work order cannot be started by your role.</p>
                    @endcan
                @endif

                @if ($workOrder->state->value === 'in_progress')
                    @can('submit', $workOrder)
                        <form method="POST" action="{{ route('work-orders.submit', $workOrder) }}" class="mt-4 space-y-4">
                            @csrf
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="completed_on" class="block text-sm font-medium text-slate-700">Completion date</label>
                                    <input id="completed_on" name="completed_on" type="date" required
                                           value="{{ old('completed_on', now()->toDateString()) }}"
                                           class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label for="completed_hours" class="block text-sm font-medium text-slate-700">
                                        Running hours at completion {{ $requiresHours ? '' : '(optional)' }}
                                    </label>
                                    <input id="completed_hours" name="completed_hours" type="number" step="0.01" min="0"
                                           @required($requiresHours) value="{{ old('completed_hours') }}"
                                           class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                                </div>
                            </div>
                            <div>
                                <label for="completion_evidence" class="block text-sm font-medium text-slate-700">Completion evidence</label>
                                <textarea id="completion_evidence" name="completion_evidence" rows="3" required
                                          class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">{{ old('completion_evidence') }}</textarea>
                            </div>
                            <button type="submit" class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
                                Submit for approval
                            </button>
                        </form>
                    @else
                        <p class="mt-3 text-sm text-slate-500">Only the assigned technician or the Chief Engineer can submit this work.</p>
                    @endcan
                @endif

                @if ($workOrder->state->value === 'submitted')
                    <div class="mt-4 grid gap-5 lg:grid-cols-2">
                        @can('returnToProgress', $workOrder)
                            <form method="POST" action="{{ route('work-orders.return', $workOrder) }}" class="space-y-3">
                                @csrf
                                <div>
                                    <label for="reason" class="block text-sm font-medium text-slate-700">Return reason</label>
                                    <textarea id="reason" name="reason" rows="3" required
                                              class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">{{ old('reason') }}</textarea>
                                </div>
                                <button type="submit" class="rounded-md border border-rose-300 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">
                                    Return to in progress
                                </button>
                            </form>
                        @endcan

                        @can('close', $workOrder)
                            <form method="POST" action="{{ route('work-orders.close', $workOrder) }}" class="space-y-3"
                                  onsubmit="return confirm('Close this work order and advance the maintenance baseline?');">
                                @csrf
                                <p class="text-sm text-slate-600">
                                    Closing advances the plan baseline using the actual completion date{{ $requiresHours ? ' and running hours' : '' }}.
                                    This action is audited.
                                </p>
                                <button type="submit" class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
                                    Approve and close
                                </button>
                            </form>
                        @endcan
                    </div>
                @endif

                @if ($workOrder->state->value === 'closed')
                    <p class="mt-3 text-sm text-slate-600">
                        This work order is closed and retained as history. The plan baseline advanced on closure.
                    </p>
                @endif
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="font-semibold text-slate-900">Spares used</h3>
                @if ($workOrder->spareMovements->isEmpty())
                    <p class="mt-3 text-sm text-slate-500">No spares have been issued against this work order.</p>
                @else
                    <div class="mt-3 overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-4 py-2">Spare</th>
                                    <th class="px-4 py-2">Quantity</th>
                                    <th class="px-4 py-2">Recorded by</th>
                                    <th class="px-4 py-2">When</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($workOrder->spareMovements as $movement)
                                    <tr>
                                        <td class="px-4 py-2">
                                            <a href="{{ route('spares.show', $movement->spareItem) }}" class="font-medium text-emerald-800 hover:underline">
                                                {{ $movement->spareItem->code }}
                                            </a>
                                            <p class="text-xs text-slate-500">{{ $movement->spareItem->description }}</p>
                                        </td>
                                        <td class="px-4 py-2">{{ $movement->quantity_delta }}</td>
                                        <td class="px-4 py-2">{{ $movement->actor?->name }}</td>
                                        <td class="px-4 py-2 text-xs text-slate-600">{{ $movement->occurred_at?->format('d M Y H:i') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="font-semibold text-slate-900">Status history</h3>
                <ol class="mt-4 space-y-4">
                    @forelse ($workOrder->histories->sortBy('created_at') as $history)
                        <li class="flex gap-3">
                            <div class="mt-1 h-2 w-2 shrink-0 rounded-full bg-emerald-600"></div>
                            <div>
                                <p class="text-sm font-medium">
                                    {{ $history->from_state ?? 'Created' }} → {{ $history->to_state }}
                                </p>
                                <p class="text-xs text-slate-500">
                                    {{ $history->actor?->name ?? 'System' }} · {{ $history->created_at?->format('d M Y H:i') }}
                                </p>
                                @if ($history->reason)
                                    <p class="mt-1 text-sm text-slate-600">{{ $history->reason }}</p>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li class="text-sm text-slate-500">No status history recorded.</li>
                    @endforelse
                </ol>
            </div>
        </section>

        <section class="space-y-6">
            @if ($isActive && $availableSpares->isNotEmpty())
                @can('issue', [$availableSpares->first(), $workOrder])
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="font-semibold text-slate-900">Issue a spare</h3>
                    <form method="POST" action="{{ route('work-orders.spares.issue', [$workOrder, $availableSpares->first()]) }}" class="mt-4 space-y-4"
                          id="issue-spare-form">
                        @csrf
                        <input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}">

                        <div>
                            <label for="spare_item_id" class="block text-sm font-medium text-slate-700">Spare item</label>
                            <select id="spare_item_id" name="spare_item_id" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                                @foreach ($availableSpares as $spare)
                                    <option value="{{ $spare->id }}"
                                            data-action="{{ route('work-orders.spares.issue', [$workOrder, $spare]) }}">
                                        {{ $spare->code }} · {{ $spare->description }} ({{ $spare->quantity }} {{ $spare->stock_unit }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="quantity" class="block text-sm font-medium text-slate-700">Quantity</label>
                            <input id="quantity" name="quantity" type="number" step="0.01" min="0.01" required
                                   value="{{ old('quantity', 1) }}"
                                   class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        </div>

                        <div>
                            <label for="spare_note" class="block text-sm font-medium text-slate-700">Note</label>
                            <input id="spare_note" name="note" maxlength="255" value="{{ old('note') }}"
                                   class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        </div>

                        <button type="submit" class="w-full rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
                            Record issue
                        </button>
                    </form>
                </div>
                @endcan
            @endif

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="font-semibold text-slate-900">Submissions</h3>
                <ul class="mt-4 space-y-4">
                    @forelse ($workOrder->submissions->sortByDesc('submitted_at') as $submission)
                        <li class="rounded-lg border border-slate-200 p-3 text-sm">
                            <p class="font-medium">Submitted {{ $submission->submitted_at?->format('d M Y H:i') }}</p>
                            <p class="text-xs text-slate-500">by {{ $submission->submittedBy?->name }}</p>
                            <p class="mt-2 text-xs text-slate-600">
                                Completed {{ $submission->completed_on?->toDateString() }}
                                @if ($submission->completed_hours !== null)
                                    · {{ $submission->completed_hours }} h
                                @endif
                            </p>
                            @if ($submission->returned_at)
                                <p class="mt-2 text-xs text-rose-700">Returned: {{ $submission->return_reason }}</p>
                            @endif
                            @if ($submission->closed_at)
                                <p class="mt-2 text-xs text-emerald-700">Closed {{ $submission->closed_at->format('d M Y H:i') }}</p>
                            @endif
                        </li>
                    @empty
                        <li class="text-sm text-slate-500">No submissions yet.</li>
                    @endforelse
                </ul>
            </div>
        </section>
    </div>

    <script>
        (function () {
            const select = document.getElementById('spare_item_id');
            const form = document.getElementById('issue-spare-form');

            if (select && form) {
                select.addEventListener('change', function () {
                    const option = this.options[this.selectedIndex];
                    if (option && option.dataset.action) {
                        form.action = option.dataset.action;
                    }
                });
            }
        })();
    </script>
@endsection
