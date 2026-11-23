@props(['active'])

@php
$classes = ($active ?? false)
            ? 'flex items-center gap-3 px-3 py-2.5 text-sm font-medium rounded-lg bg-zinc-800 text-white'
            : 'flex items-center gap-3 px-3 py-2.5 text-sm font-medium rounded-lg text-zinc-400 hover:text-zinc-100 hover:bg-zinc-800/60 transition';
@endphp

@php
$iconClasses = ($active ?? false) ? 'text-emerald-400' : 'text-zinc-400';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    <span class="{{ $iconClasses }}">{{ $icon ?? '' }}</span>
    <span>{{ $slot }}</span>
</a>
