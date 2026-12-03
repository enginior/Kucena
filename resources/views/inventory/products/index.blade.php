<x-app-layout>
    <x-slot name="title">{{ __('Products') }}</x-slot>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">
            {{ __('Packaged Products') }}
        </h2>
    </x-slot>

    @include('inventory.partials.nav')

    @if (session('status'))
        <div class="mb-4 p-3 rounded-lg bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm">
            {{ session('status') }}
        </div>
    @endif

    <div class="mb-6 flex flex-wrap items-center gap-3">
        <div class="flex-grow sm:flex-grow-0">
            <x-search-bar :action="route('inventory.products.index')" placeholder="Search by name, brand, or barcode…" />
        </div>
        <p class="text-sm text-zinc-500">{{ $products->total() }} product(s)</p>
    </div>

    <div class="bg-zinc-900 rounded-xl border border-zinc-800 p-6 mb-6">
        <form method="POST" action="{{ route('inventory.products.store') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-4">
            @csrf
            <div>
                <x-input-label for="name" :value="__('Product Name')" />
                <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" placeholder="e.g. Silver Swan Soy Sauce" required />
            </div>
            <div>
                <x-input-label for="brand" :value="__('Brand')" />
                <x-text-input id="brand" name="brand" type="text" class="mt-1 block w-full" placeholder="e.g. Silver Swan" />
            </div>
            <div>
                <x-input-label for="category_id" :value="__('Category')" />
                <select id="category_id" name="category_id" class="mt-1 block w-full rounded-md border-zinc-700 bg-zinc-800 text-zinc-100">
                    <option value="">— None —</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <x-input-label for="ingredient_id" :value="__('Generic Ingredient')" />
                <select id="ingredient_id" name="ingredient_id" class="mt-1 block w-full rounded-md border-zinc-700 bg-zinc-800 text-zinc-100">
                    <option value="">— None —</option>
                    @foreach ($ingredients as $ing)
                        <option value="{{ $ing->id }}">{{ $ing->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-4 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <x-input-label for="barcode" :value="__('Barcode')" />
                    <x-text-input id="barcode" name="barcode" type="text" class="mt-1 block w-full" placeholder="Optional" />
                </div>
                <div>
                    <x-input-label for="package_size" :value="__('Package Size')" />
                    <x-text-input id="package_size" name="package_size" type="text" class="mt-1 block w-full" placeholder="e.g. 320 ml" />
                </div>
                <div class="flex items-end justify-end">
                    <x-primary-button>{{ __('Add Product') }}</x-primary-button>
                </div>
            </div>
        </form>
    </div>

    <div class="space-y-3">
        @if ($products->isEmpty())
            <div class="bg-zinc-900 rounded-xl border border-zinc-800 p-8 text-center">
                <p class="text-zinc-400">
                    @if (request()->filled('q'))
                        No products match <span class="text-emerald-400 font-medium">"{{ request('q') }}"</span>.
                    @else
                        No products yet. Add product definitions here, then log your stock for them under Available Items.
                    @endif
                </p>
            </div>
        @else
            @foreach ($products as $product)
                <div class="bg-zinc-900 rounded-xl border border-zinc-800 p-4 flex items-center gap-4"
                     x-data="{ editing: false }">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="font-medium text-white truncate">{{ $product->name }}</span>
                            @if ($product->brand)
                                <span class="text-xs px-2 py-0.5 rounded-full bg-sky-500/15 text-sky-300">{{ $product->brand }}</span>
                            @endif
                        </div>
                        <div class="text-sm text-zinc-500">
                            {{ $product->ingredient ? 'Maps to: '.$product->ingredient->name : ($product->category?->name ?? '—') }}
                            {{ $product->package_size ? ' · '.$product->package_size : '' }}
                        </div>
                    </div>

                    <div class="flex items-center gap-1 shrink-0">
                        <button type="button" @click="editing = !editing"
                            class="p-2 rounded-lg text-zinc-400 hover:text-zinc-100 hover:bg-zinc-800 transition" title="Edit">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" /></svg>
                        </button>
                        <form method="POST" action="{{ route('inventory.products.destroy', $product) }}"
                              @submit.prevent="$store.confirm.ask({
                                  title: 'Delete this product?',
                                  message: 'It will be removed from your catalog. Inventory items that reference it keep their data but lose the link.',
                                  confirmLabel: 'Delete',
                              }).then(ok => ok && $el.submit())">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="p-2 rounded-lg text-zinc-400 hover:text-red-400 hover:bg-red-500/10 transition" title="Delete">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" /></svg>
                            </button>
                        </form>
                    </div>

                    <!-- Inline edit form -->
                    <div x-show="editing" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
                        <div class="fixed inset-0 bg-black/70" @click="editing = false"></div>
                        <form method="POST" action="{{ route('inventory.products.update', $product) }}"
                              class="relative bg-zinc-900 border border-zinc-800 rounded-xl shadow-2xl p-6 w-full max-w-md space-y-4">
                            @csrf
                            @method('PUT')
                            <h4 class="text-lg font-semibold text-white">Edit Product</h4>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <x-input-label for="name" :value="__('Product Name')" />
                                    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" value="{{ $product->name }}" required />
                                </div>
                                <div>
                                    <x-input-label for="brand" :value="__('Brand')" />
                                    <x-text-input id="brand" name="brand" type="text" class="mt-1 block w-full" value="{{ $product->brand }}" />
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <x-input-label for="barcode" :value="__('Barcode')" />
                                    <x-text-input id="barcode" name="barcode" type="text" class="mt-1 block w-full" value="{{ $product->barcode }}" />
                                </div>
                                <div>
                                    <x-input-label for="package_size" :value="__('Package Size')" />
                                    <x-text-input id="package_size" name="package_size" type="text" class="mt-1 block w-full" value="{{ $product->package_size }}" />
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <x-input-label for="category_id" :value="__('Category')" />
                                    <select id="category_id" name="category_id" class="mt-1 block w-full rounded-md border-zinc-700 bg-zinc-800 text-zinc-100">
                                        <option value="">— None —</option>
                                        @foreach ($categories as $cat)
                                            <option value="{{ $cat->id }}" @selected($cat->id == $product->category_id)>{{ $cat->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <x-input-label for="ingredient_id" :value="__('Generic Ingredient')" />
                                    <select id="ingredient_id" name="ingredient_id" class="mt-1 block w-full rounded-md border-zinc-700 bg-zinc-800 text-zinc-100">
                                        <option value="">— None —</option>
                                        @foreach ($ingredients as $ing)
                                            <option value="{{ $ing->id }}" @selected($ing->id == $product->ingredient_id)>{{ $ing->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="flex justify-end gap-3 pt-2">
                                <x-secondary-button type="button" @click="editing = false">{{ __('Cancel') }}</x-secondary-button>
                                <x-primary-button>{{ __('Save') }}</x-primary-button>
                            </div>
                        </form>
                    </div>
                </div>
            @endforeach
        @endif

        @if ($products->hasPages())
            <div class="pt-2">
                {{ $products->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
