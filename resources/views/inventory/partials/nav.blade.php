<div class="flex flex-wrap items-center gap-2 mb-6">
    <a href="{{ route('inventory.index') }}"
       class="px-3 py-1.5 text-sm font-medium rounded-lg {{ request()->routeIs('inventory.index') || request()->routeIs('inventory.edit') ? 'bg-emerald-600 text-white' : 'bg-zinc-800 text-zinc-300 hover:bg-zinc-700' }}">
        Available Items
    </a>
    <a href="{{ route('inventory.ingredients.index') }}"
       class="px-3 py-1.5 text-sm font-medium rounded-lg {{ request()->routeIs('inventory.ingredients*') ? 'bg-emerald-600 text-white' : 'bg-zinc-800 text-zinc-300 hover:bg-zinc-700' }}">
        Ingredients
    </a>
    <a href="{{ route('inventory.products.index') }}"
       class="px-3 py-1.5 text-sm font-medium rounded-lg {{ request()->routeIs('inventory.products*') ? 'bg-emerald-600 text-white' : 'bg-zinc-800 text-zinc-300 hover:bg-zinc-700' }}">
        Products
    </a>
    <a href="{{ route('inventory.expiring') }}"
       class="px-3 py-1.5 text-sm font-medium rounded-lg {{ request()->routeIs('inventory.expiring') ? 'bg-emerald-600 text-white' : 'bg-zinc-800 text-zinc-300 hover:bg-zinc-700' }}">
        Expiring
    </a>
    <a href="{{ route('inventory.history') }}"
       class="px-3 py-1.5 text-sm font-medium rounded-lg {{ request()->routeIs('inventory.history') ? 'bg-emerald-600 text-white' : 'bg-zinc-800 text-zinc-300 hover:bg-zinc-700' }}">
        History
    </a>
    <div class="flex-grow"></div>
    <button
        x-data
        @click="$dispatch('open-add-modal')"
        class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg bg-emerald-600 text-white hover:bg-emerald-500 transition">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
        Add Item
    </button>
</div>
