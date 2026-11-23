<x-app-layout>
    <x-slot name="title">{{ __('Inventory History') }}</x-slot>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">
            {{ __('Inventory History') }}
        </h2>
    </x-slot>

    @include('inventory.partials.nav')

    @php
        $typeStyles = [
            'added' => ['bg-emerald-500/10 text-emerald-300 border-emerald-500/30', 'Added'],
            'updated' => ['bg-sky-500/10 text-sky-300 border-sky-500/30', 'Adjusted'],
            'removed' => ['bg-red-500/10 text-red-300 border-red-500/30', 'Removed'],
            'consumed' => ['bg-amber-500/10 text-amber-300 border-amber-500/30', 'Cooked'],
        ];

        $formatQuantity = fn ($value) => rtrim(rtrim(number_format((float) $value, 3, '.', ''), '0'), '.');
    @endphp

    <div class="mb-6 flex flex-wrap items-center gap-2">
        @php
            $filters = ['' => 'All Activity'] + [
                'added' => 'Added',
                'updated' => 'Adjusted',
                'removed' => 'Removed',
                'consumed' => 'Cooked',
            ];
        @endphp

        @foreach ($filters as $value => $label)
            <a href="{{ route('inventory.history', array_filter(['type' => $value])) }}"
               class="px-3 py-1.5 rounded-full text-sm border transition {{ $type === ($value ?: 'all') ? 'bg-emerald-500/15 border-emerald-500/40 text-emerald-300' : 'bg-zinc-900 border-zinc-800 text-zinc-400 hover:border-zinc-700' }}">
                {{ $label }}
            </a>
        @endforeach

        <p class="ml-auto text-sm text-zinc-500">{{ $movements->total() }} {{ Str::plural('entry', $movements->total()) }}</p>
    </div>

    @if ($movements->isEmpty())
        <div class="bg-zinc-900 rounded-xl border border-zinc-800 p-8 text-center">
            <div class="mx-auto mb-4 h-14 w-14 rounded-2xl bg-emerald-500/10 flex items-center justify-center">
                <svg class="h-7 w-7 text-emerald-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            </div>
            <h3 class="text-lg font-semibold text-white">
                @if ($type !== 'all')
                    No {{ strtolower($typeStyles[$type][1]) }} activity yet
                @else
                    No inventory activity yet
                @endif
            </h3>
            <p class="mt-2 text-sm text-zinc-400 max-w-md mx-auto">
                Stock changes appear here as you add, adjust, remove, or cook inventory items.
            </p>
            @if ($type !== 'all')
                <div class="mt-5">
                    <a href="{{ route('inventory.history') }}">
                        <x-secondary-button type="button">Show All Activity</x-secondary-button>
                    </a>
                </div>
            @endif
        </div>
    @else
        <div class="overflow-hidden rounded-xl border border-zinc-800 bg-zinc-900">
            <ul class="divide-y divide-zinc-800">
                @foreach ($movements as $movement)
                    @php
                        [$badgeClass, $badgeLabel] = $typeStyles[$movement->type] ?? [null, ucfirst($movement->type)];
                        $change = $movement->quantity_change;
                        $sign = $change > 0 ? '+' : '';
                    @endphp

                    <li class="flex items-center gap-4 p-4">
                        <span class="shrink-0 rounded-full border px-2 py-0.5 text-xs {{ $badgeClass }}">
                            {{ $badgeLabel }}
                        </span>

                        <div class="min-w-0 flex-1">
                            <div class="truncate font-medium text-white">{{ $movement->label }}</div>
                            <div class="truncate text-sm text-zinc-400">
                                @if ($movement->recipe)
                                    For
                                    <a href="{{ route('recipes.show', $movement->recipe) }}" class="text-emerald-400 hover:text-emerald-300">
                                        {{ $movement->recipe->name }}
                                    </a>
                                @else
                                    {{ $movement->note ?? '—' }}
                                @endif
                            </div>
                        </div>

                        <div class="shrink-0 text-right">
                            <div class="font-semibold {{ $change > 0 ? 'text-emerald-400' : ($change < 0 ? 'text-red-400' : 'text-zinc-400') }}">
                                {{ $sign }}{{ $formatQuantity($change) }}
                                <span class="text-sm font-normal text-zinc-400">{{ $movement->unit }}</span>
                            </div>
                            @if ($movement->quantity_after !== null)
                                <div class="text-xs text-zinc-500">
                                    {{ $formatQuantity($movement->quantity_after) }} {{ $movement->unit }} left
                                </div>
                            @endif
                        </div>

                        <div class="hidden shrink-0 text-right text-xs text-zinc-500 sm:block">
                            <div>{{ $movement->created_at->format('M j, Y') }}</div>
                            <div>{{ $movement->created_at->format('g:i A') }}</div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>

        @if ($movements->hasPages())
            <div class="mt-6">
                {{ $movements->links() }}
            </div>
        @endif
    @endif
</x-app-layout>
