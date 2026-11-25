@php
    $tone = match ($status->value) {
        'overdue' => 'rose',
        'due' => 'amber',
        'incomplete' => 'sky',
        default => 'emerald',
    };
@endphp

<x-badge :tone="$tone">{{ $status->label() }}</x-badge>
