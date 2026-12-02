@php
    $mobile = $mobile ?? false;
    $linkBase = $mobile
        ? 'rounded px-2 py-1 text-slate-600 hover:bg-slate-100'
        : 'flex items-center justify-between rounded-md px-3 py-2 text-sm text-slate-300 hover:bg-slate-800 hover:text-white';
    $active = $mobile ? 'bg-slate-100 font-semibold text-slate-900' : 'bg-slate-800 text-white font-semibold';

    $items = [
        ['label' => 'Dashboard', 'route' => 'dashboard', 'pattern' => 'dashboard'],
        ['label' => 'Assets', 'route' => 'assets.index', 'pattern' => 'assets.*'],
        ['label' => 'Maintenance plans', 'route' => 'plans.index', 'pattern' => 'plans.*'],
        ['label' => 'Meter readings', 'route' => 'meter-readings.index', 'pattern' => 'meter-readings.*'],
        ['label' => 'Work orders', 'route' => 'work-orders.index', 'pattern' => 'work-orders.*'],
        ['label' => 'Spares', 'route' => 'spares.index', 'pattern' => 'spares.*'],
        ['label' => 'History', 'route' => 'history.index', 'pattern' => 'history.*'],
    ];

    if (auth()->user()->isChiefEngineer()) {
        $items[] = ['label' => 'Audit trail', 'route' => 'audit.index', 'pattern' => 'audit.*'];
    }

    $items[] = ['label' => 'Help', 'route' => 'help.index', 'pattern' => 'help.*'];
@endphp

<div class="{{ $mobile ? 'contents' : 'mt-4 space-y-1 px-3 pb-6' }}">
    @foreach ($items as $item)
        <a href="{{ route($item['route']) }}"
           class="{{ $linkBase }} {{ request()->routeIs($item['pattern']) ? $active : '' }}">
            {{ $item['label'] }}
        </a>
    @endforeach
</div>
