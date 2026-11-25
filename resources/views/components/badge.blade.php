@props(['tone' => 'slate'])

@php
    $classes = match ($tone) {
        'emerald' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
        'amber' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'rose' => 'bg-rose-50 text-rose-800 ring-rose-200',
        'sky' => 'bg-sky-50 text-sky-800 ring-sky-200',
        'slate' => 'bg-slate-100 text-slate-700 ring-slate-200',
        'indigo' => 'bg-indigo-50 text-indigo-800 ring-indigo-200',
        default => 'bg-slate-100 text-slate-700 ring-slate-200',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset '.$classes]) }}>
    {{ $slot }}
</span>
