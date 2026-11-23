<x-app-layout>
    <x-slot name="title">{{ __('Expiring Soon') }}</x-slot>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">
            {{ __('Expiring Soon') }}
        </h2>
    </x-slot>

    @include('inventory.partials.nav')

    @php
        $groups = [
            'expired' => $items->filter(fn ($item) => $item->expiration_date->lt(today())),
            'today' => $items->filter(fn ($item) => $item->expiration_date->isToday()),
            'soon' => $items->filter(fn ($item) => $item->expiration_date->isAfter(today())),
        ];

        $windows = [3 => '3 days', 7 => '1 week', 14 => '2 weeks', 30 => '1 month'];
    @endphp

    <div class="mb-6 flex flex-wrap items-center gap-2">
        @foreach ($windows as $window => $label)
            <a href="{{ route('inventory.expiring', ['days' => $window]) }}"
               class="px-3 py-1.5 rounded-full text-sm border transition {{ $days === $window ? 'bg-emerald-500/15 border-emerald-500/40 text-emerald-300' : 'bg-zinc-900 border-zinc-800 text-zinc-400 hover:border-zinc-700' }}">
                {{ $label }}
            </a>
        @endforeach
        <p class="ml-auto text-sm text-zinc-500">
            {{ $items->count() }} {{ Str::plural('item', $items->count()) }} in the next {{ $days }} days
        </p>
    </div>

    @if ($items->isEmpty())
        <div class="bg-zinc-900 rounded-xl border border-zinc-800 p-8 text-center">
            <div class="mx-auto mb-4 h-14 w-14 rounded-2xl bg-emerald-500/10 flex items-center justify-center">
                <svg class="h-7 w-7 text-emerald-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            </div>
            <h3 class="text-lg font-semibold text-white">Nothing expiring soon</h3>
            <p class="mt-2 text-sm text-zinc-400 max-w-md mx-auto">
                No stock expires within the next {{ $days }} days.
                @if ($days < 30)
                    Try a longer window to look further ahead.
                @endif
            </p>
        </div>
    @else
        <div class="space-y-8">
            @foreach ([
                'expired' => ['Expired', 'text-red-300', 'border-red-500/30', 'bg-red-500/10'],
                'today' => ['Expires today', 'text-amber-300', 'border-amber-500/30', 'bg-amber-500/10'],
                'soon' => ['Expiring soon', 'text-amber-200', 'border-amber-500/20', 'bg-amber-500/5'],
            ] as $key => [$heading, $headingClass, $borderClass, $badgeClass])
                @continue($groups[$key]->isEmpty())

                <section>
                    <h3 class="mb-3 flex items-center gap-2 text-sm font-semibold uppercase tracking-wide {{ $headingClass }}">
                        {{ $heading }}
                        <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $badgeClass }}">{{ $groups[$key]->count() }}</span>
                    </h3>

                    <div class="space-y-3">
                        @foreach ($groups[$key] as $item)
                            @php
                                $name = $item->product?->name ?? $item->ingredient?->name ?? 'Unknown item';
                                $subtitle = $item->product?->brand
                                    ?? $item->ingredient?->category?->name
                                    ?? $item->notes;

                                if ($item->expiration_date->lt(today())) {
                                    $timing = 'Expired '.(int) abs($item->expiration_date->diffInDays(today())).' '.
                                        Str::plural('day', (int) abs($item->expiration_date->diffInDays(today()))).' ago';
                                } elseif ($item->expiration_date->isToday()) {
                                    $timing = 'Expires today';
                                } else {
                                    $left = (int) abs(today()->diffInDays($item->expiration_date));
                                    $timing = 'In '.$left.' '.Str::plural('day', $left);
                                }
                            @endphp

                            <div class="flex items-center gap-4 rounded-xl border bg-zinc-900 p-4 {{ $key === 'expired' ? $borderClass : 'border-zinc-800' }}">
                                <div class="h-10 w-10 shrink-0 rounded-lg {{ $key === 'expired' ? 'bg-red-500/10 text-red-400' : 'bg-amber-500/10 text-amber-400' }} flex items-center justify-center">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                </div>

                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2">
                                        <span class="truncate font-medium text-white">{{ $name }}</span>
                                        @if ($item->product_id)
                                            <span class="shrink-0 rounded-full bg-sky-500/15 px-2 py-0.5 text-xs text-sky-300">Product</span>
                                        @endif
                                    </div>
                                    <div class="truncate text-sm text-zinc-400">
                                        {{ $subtitle ?: '—' }}
                                    </div>
                                </div>

                                <div class="shrink-0 text-right">
                                    <div class="font-semibold text-white">
                                        {{ rtrim(rtrim(number_format((float) $item->quantity, 3, '.', ''), '0'), '.') }}
                                        <span class="text-sm font-normal text-zinc-400">{{ $item->unit }}</span>
                                    </div>
                                    <div class="text-xs {{ $key === 'expired' ? 'text-red-400' : 'text-amber-400' }}">
                                        {{ $timing }} · {{ $item->expiration_date->format('M j, Y') }}
                                    </div>
                                </div>

                                <a href="{{ route('inventory.edit', $item) }}"
                                   class="shrink-0 rounded-lg p-2 text-zinc-400 transition hover:bg-zinc-800 hover:text-zinc-100"
                                   title="Edit">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" /></svg>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    @endif
</x-app-layout>
