@extends('layouts.app')

@section('title', 'Audit trail')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-600">Every material action records the actor, target, reason and timestamp.</p>
        <a href="{{ route('reports.audit') }}" class="text-sm font-medium text-emerald-700 hover:underline">Export audit CSV</a>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">When</th>
                        <th class="px-5 py-3">Actor</th>
                        <th class="px-5 py-3">Action</th>
                        <th class="px-5 py-3">Record</th>
                        <th class="px-5 py-3">Reason</th>
                        <th class="px-5 py-3">Changes</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($events as $event)
                        <tr>
                            <td class="px-5 py-3 text-xs text-slate-600">{{ $event->created_at?->format('d M Y H:i') }}</td>
                            <td class="px-5 py-3">{{ $event->actor?->name ?? 'System' }}</td>
                            <td class="px-5 py-3 font-medium">{{ $event->action }}</td>
                            <td class="px-5 py-3 text-xs text-slate-600">
                                {{ class_basename($event->auditable_type) }} #{{ $event->auditable_id }}
                            </td>
                            <td class="px-5 py-3 text-xs text-slate-600">{{ $event->reason ?? '—' }}</td>
                            <td class="px-5 py-3 text-xs text-slate-500">
                                @if ($event->changes)
                                    <code class="break-all">{{ json_encode($event->changes) }}</code>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-sm text-slate-500">No audit events recorded.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($events->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $events->links() }}</div>
        @endif
    </div>
@endsection
