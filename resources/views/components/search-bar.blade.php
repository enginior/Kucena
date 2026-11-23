@props(['action', 'name' => 'q', 'placeholder' => 'Search…', 'hidden' => []])

<form method="GET" action="{{ $action }}" class="relative">
    @foreach ($hidden as $key => $value)
        @if ($value !== '' && $value !== null)
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endif
    @endforeach

    <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-zinc-500" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>

    <input type="search" name="{{ $name }}" value="{{ request($name) }}" placeholder="{{ $placeholder }}"
           class="w-full sm:w-72 pl-9 pr-9 py-2 text-sm rounded-lg border border-zinc-700 bg-zinc-800 text-zinc-100 placeholder-zinc-500 focus:border-emerald-500 focus:ring-emerald-500">

    @if (request($name) !== null && request($name) !== '')
        <a href="{{ $action . (count($hidden) ? '?' . http_build_query($hidden) : '') }}"
           class="absolute right-3 top-1/2 -translate-y-1/2 text-zinc-500 hover:text-zinc-300" title="Clear search">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
        </a>
    @endif
</form>