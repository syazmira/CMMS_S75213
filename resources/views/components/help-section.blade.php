@props(['id', 'title', 'icon' => '', 'keywords' => ''])

<section id="{{ $id }}"
         data-help-section
         data-help-keywords="{{ $keywords }}"
         {{ $attributes->merge(['class' => 'scroll-mt-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm']) }}>
    <h2 class="flex items-center gap-2 text-lg font-semibold text-slate-900">
        @if ($icon !== '')
            <span aria-hidden="true">{{ $icon }}</span>
        @endif
        {{ $title }}
    </h2>
    <div class="mt-3 space-y-4 text-sm leading-relaxed text-slate-700">
        {{ $slot }}
    </div>
</section>
