<x-app-layout>
    <x-slot name="title">{{ __('Inventory') }}</x-slot>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">
            {{ __('Inventory') }}
        </h2>
    </x-slot>

    @include('inventory.partials.nav')

    @if ($expiringCount > 0)
        <a href="{{ route('inventory.expiring') }}"
           class="mb-4 flex items-center gap-3 rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-200 hover:bg-amber-500/15 transition">
            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" /></svg>
            <span class="flex-1">
                <span class="font-semibold">{{ $expiringCount }}</span>
                {{ Str::plural('item', $expiringCount) }} expiring within 7 days or already expired.
            </span>
            <span class="shrink-0 text-amber-300">Review →</span>
        </a>
    @endif

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <x-search-bar
            :action="route('inventory.index')"
            name="filter"
            :hidden="array_filter(['stock' => $stock !== 'all' ? $stock : null, 'location' => $location, 'category_id' => $selectedCategoryId])"
            placeholder="Search by ingredient or product…"
        />

        <div class="flex flex-wrap items-center gap-2">
            @foreach (['all' => 'All', 'in' => 'In Stock', 'out' => 'Out of Stock'] as $value => $label)
                @php
                    $params = array_filter([
                        'filter' => request('filter'),
                        'stock' => $value !== 'all' ? $value : null,
                        'location' => $location,
                        'category_id' => $selectedCategoryId,
                    ], fn ($v) => $v !== null && $v !== '');
                @endphp
                <a href="{{ route('inventory.index', $params) }}"
                   class="px-3 py-1.5 rounded-full text-sm border transition {{ $stock === $value ? 'bg-emerald-500/15 border-emerald-500/40 text-emerald-300' : 'bg-zinc-900 border-zinc-800 text-zinc-400 hover:border-zinc-700' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('inventory.index') }}" class="flex flex-wrap items-center gap-2 sm:ml-auto">
            @if (request()->filled('filter'))
                <input type="hidden" name="filter" value="{{ request('filter') }}">
            @endif
            @if ($stock !== 'all')
                <input type="hidden" name="stock" value="{{ $stock }}">
            @endif
            <select name="location" onchange="this.form.submit()" aria-label="Filter by location"
                    class="rounded-lg border border-zinc-700 bg-zinc-800 py-2 pl-3 pr-8 text-sm text-zinc-100 focus:border-emerald-500 focus:ring-emerald-500">
                <option value="">All Locations</option>
                @foreach ($locations as $key => $label)
                    <option value="{{ $key }}" @selected($location === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="category_id" onchange="this.form.submit()" aria-label="Filter by category"
                    class="rounded-lg border border-zinc-700 bg-zinc-800 py-2 pl-3 pr-8 text-sm text-zinc-100 focus:border-emerald-500 focus:ring-emerald-500">
                <option value="">All Categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected($selectedCategoryId === $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="space-y-3">
        @if ($items->isEmpty())
            <div class="bg-zinc-900 rounded-xl border border-zinc-800 p-8 text-center">
                <p class="text-zinc-400">
                    @if (request()->filled('filter') || $stock !== 'all' || $location || $selectedCategoryId)
                        No items match the current filters.
                        <a href="{{ route('inventory.index') }}" class="text-emerald-400 hover:text-emerald-300 font-medium ml-1">Clear filters</a>
                    @else
                        Your inventory is empty. Click <span class="text-emerald-400 font-medium">Add Item</span> to get started.
                    @endif
                </p>
            </div>
        @else
            @foreach ($items as $item)
                @php $thumb = $item->image ? app(\App\Services\ImageService::class)->thumbPath($item->image) : null; @endphp
                <div class="bg-zinc-900 rounded-xl border border-zinc-800 p-4 flex items-center gap-4">
                    <div class="h-10 w-10 rounded-lg shrink-0 overflow-hidden">
                        @if ($item->image)
                            <img src="{{ asset('storage/' . ($thumb ?? $item->image)) }}" alt="" class="h-10 w-10 object-cover">
                        @else
                            <div class="{{ $item->product_id ? 'bg-sky-500/10 text-sky-400' : 'bg-emerald-500/10 text-emerald-400' }} h-10 w-10 flex items-center justify-center">
                            @if ($item->product_id)
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" /></svg>
                            @else
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 7.125C2.25 6.504 2.754 6 3.375 6h17.25c.621 0 1.125.504 1.125 1.125v2.25c0 .621-.504 1.125-1.125 1.125h-17.25c-.621 0-1.125-.504-1.125-1.125v-2.25zm0 7.5c0-.621.504-1.125 1.125-1.125h17.25c.621 0 1.125.504 1.125 1.125v2.25c0 .621-.504 1.125-1.125 1.125h-17.25c-.621 0-1.125-.504-1.125-1.125v-2.25z" /></svg>
                            @endif
                            </div>
                        @endif
                    </div>

                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="font-medium text-white truncate">
                                {{ $item->product_id ? $item->product->name : $item->ingredient->name }}
                            </span>
                            @if ($item->product_id)
                                <span class="text-xs px-2 py-0.5 rounded-full bg-sky-500/15 text-sky-300">Product</span>
                            @else
                                <span class="text-xs px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-300">Fresh</span>
                            @endif
                            @if ($item->location && isset($locations[$item->location]))
                                <span class="text-xs px-2 py-0.5 rounded-full bg-zinc-800 text-zinc-300 border border-zinc-700">{{ $locations[$item->location] }}</span>
                            @endif
                        </div>
                        <div class="text-sm text-zinc-400 truncate">
                            @if ($item->product_id && $item->product->brand)
                                {{ $item->product->brand }}{{ $item->product->ingredient ? ' · '.$item->product->ingredient->name : '' }}
                            @elseif ($item->ingredient && $item->ingredient->category)
                                {{ $item->ingredient->category->name }}
                            @else
                                {{ $item->notes ?? '—' }}
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-3 shrink-0">
                        <div class="flex items-center gap-1">
                            <form method="POST" action="{{ route('inventory.adjust', $item) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="delta" value="-1">
                                <button type="submit"
                                        @disabled((float) $item->quantity <= 0)
                                        class="h-7 w-7 rounded-md border border-zinc-700 bg-zinc-800 text-zinc-300 hover:bg-zinc-700 hover:text-white disabled:opacity-40 disabled:cursor-not-allowed transition flex items-center justify-center text-sm font-medium"
                                        title="Decrease by 1">
                                    −
                                </button>
                            </form>
                            <div class="text-right min-w-[4.5rem] px-1">
                                <div class="font-semibold {{ (float) $item->quantity <= 0 ? 'text-zinc-500' : 'text-white' }}">
                                    {{ $item->quantity }} <span class="text-sm font-normal text-zinc-400">{{ $item->unit }}</span>
                                </div>
                                @if ((float) $item->quantity <= 0)
                                    <div class="text-xs text-zinc-500">Out of stock</div>
                                @elseif ($item->expiration_date)
                                    @php
                                        $isExpired = $item->expiration_date->lt(today());
                                        $isToday = $item->expiration_date->isToday();
                                        $isSoon = ! $isExpired && ! $isToday && today()->diffInDays($item->expiration_date) <= 7;
                                    @endphp
                                    <div class="text-xs {{ $isExpired ? 'text-red-400' : (($isToday || $isSoon) ? 'text-amber-400' : 'text-zinc-500') }}">
                                        @if ($isExpired)
                                            Expired
                                        @elseif ($isToday)
                                            Expires today
                                        @else
                                            Expires {{ $item->expiration_date->format('M j') }}
                                        @endif
                                    </div>
                                @endif
                            </div>
                            <form method="POST" action="{{ route('inventory.adjust', $item) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="delta" value="1">
                                <button type="submit"
                                        class="h-7 w-7 rounded-md border border-zinc-700 bg-zinc-800 text-zinc-300 hover:bg-zinc-700 hover:text-white transition flex items-center justify-center text-sm font-medium"
                                        title="Increase by 1">
                                    +
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="flex items-center gap-1 shrink-0">
                        <a href="{{ route('inventory.edit', $item) }}"
                           class="p-2 rounded-lg text-zinc-400 hover:text-zinc-100 hover:bg-zinc-800 transition"
                           title="Edit">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" /></svg>
                        </a>
                        <form method="POST" action="{{ route('inventory.destroy', $item) }}" x-data
                              @submit.prevent="$store.confirm.ask({
                                  title: 'Remove this item?',
                                  message: 'It will be removed from your inventory. Stock history is kept.',
                                  confirmLabel: 'Remove',
                              }).then(ok => ok && $el.submit())">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="p-2 rounded-lg text-zinc-400 hover:text-red-400 hover:bg-red-500/10 transition" title="Delete">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" /></svg>
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        @endif

        @if ($items->hasPages())
            <div class="pt-2">
                {{ $items->links() }}
            </div>
        @endif
    </div>

    @if (session('status'))
        <div class="mt-4 p-3 rounded-lg bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm">
            {{ session('status') }}
        </div>
    @endif

    @include('inventory.partials.add-item')
</x-app-layout>
