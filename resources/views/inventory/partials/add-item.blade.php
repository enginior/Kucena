<div
    x-data="{ open: false, type: 'ingredient' }"
    x-on:open-add-modal.window="open = true"
    x-on:close.stop="open = false"
    x-show="open"
    x-transition.opacity
    class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4"
    style="display: none;"
>
    <div class="fixed inset-0 bg-black/70" @click="open = false"></div>

    <div class="relative bg-zinc-900 border border-zinc-800 w-full sm:max-w-lg rounded-t-2xl sm:rounded-2xl shadow-2xl max-h-[90vh] overflow-y-auto">
        <form method="POST" action="{{ route('inventory.store') }}" enctype="multipart/form-data" class="p-6">
            @csrf
            <input type="hidden" name="type" :value="type">

            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-white">Add to Inventory</h3>
                <button type="button" @click="open = false" class="text-zinc-400 hover:text-zinc-200">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <!-- Type tabs -->
            <div class="grid grid-cols-2 gap-1 p-1 bg-zinc-800 rounded-lg mb-5">
                <button type="button" @click="type = 'ingredient'"
                    class="py-2 text-sm font-medium rounded-md transition"
                    :class="type === 'ingredient' ? 'bg-emerald-600 text-white' : 'text-zinc-400'">
                    Fresh / Ingredient
                </button>
                <button type="button" @click="type = 'product'"
                    class="py-2 text-sm font-medium rounded-md transition"
                    :class="type === 'product' ? 'bg-emerald-600 text-white' : 'text-zinc-400'">
                    Packaged / Product
                </button>
            </div>

            <div class="space-y-4">
                <!-- Fresh ingredient picker -->
                <div x-show="type === 'ingredient'">
                    @if ($ingredients->isEmpty())
                        <div class="rounded-lg bg-zinc-800/50 border border-zinc-800 p-4 text-sm text-zinc-300">
                            No ingredients defined yet. <a href="{{ route('inventory.ingredients.index') }}" class="text-emerald-400 hover:text-emerald-300 font-medium">Add an ingredient</a> first, then log your stock here.
                        </div>
                    @else
                        <div>
                            <x-input-label for="ingredient_id" :value="__('Ingredient')" />
                            <select id="ingredient_id" name="ingredient_id" class="mt-1 block w-full rounded-md border-zinc-700 bg-zinc-800 text-zinc-100" required>
                                <option value="">— Select ingredient —</option>
                                @foreach ($ingredients as $ing)
                                    <option value="{{ $ing->id }}">{{ $ing->name }}{{ $ing->category ? ' · '.$ing->category->name : '' }}</option>
                                @endforeach
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('ingredient_id')" />
                        </div>
                    @endif
                </div>

                <!-- Packaged product picker -->
                <div x-show="type === 'product'">
                    @if ($products->isEmpty())
                        <div class="rounded-lg bg-zinc-800/50 border border-zinc-800 p-4 text-sm text-zinc-300">
                            No products defined yet. <a href="{{ route('inventory.products.index') }}" class="text-sky-400 hover:text-sky-300 font-medium">Add a product</a> first, then log your stock here.
                        </div>
                    @else
                        <div>
                            <x-input-label for="product_id" :value="__('Product')" />
                            <select id="product_id" name="product_id" class="mt-1 block w-full rounded-md border-zinc-700 bg-zinc-800 text-zinc-100" required>
                                <option value="">— Select product —</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}">{{ $product->name }}{{ $product->brand ? ' · '.$product->brand : '' }}</option>
                                @endforeach
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('product_id')" />
                        </div>
                    @endif
                </div>

                <!-- Shared stock fields -->
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="quantity" :value="__('Quantity')" />
                        <x-text-input id="quantity" name="quantity" type="number" step="any" min="0" class="mt-1 block w-full" placeholder="0" />
                    </div>
                    <div>
                        <x-input-label for="unit" :value="__('Unit')" />
                        <x-text-input id="unit" name="unit" type="text" class="mt-1 block w-full" placeholder="pcs / g / ml" list="unit-suggestions" />
                        <datalist id="unit-suggestions">
                            <option value="pcs"></option>
                            <option value="g"></option>
                            <option value="kg"></option>
                            <option value="ml"></option>
                            <option value="L"></option>
                            <option value="tsp"></option>
                            <option value="tbsp"></option>
                            <option value="cloves"></option>
                            <option value="bundle"></option>
                            <option value="can"></option>
                            <option value="bottle"></option>
                        </datalist>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="expiration_date" :value="__('Expiration Date')" />
                        <x-text-input id="expiration_date" name="expiration_date" type="date" class="mt-1 block w-full" />
                    </div>
                </div>

                <div>
                    <x-input-label for="image" :value="__('Image (optional)')" />
                    <input id="image" name="image" type="file" accept="image/*"
                           class="mt-1 block w-full text-sm text-zinc-300 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:bg-zinc-700 file:text-zinc-200 hover:file:bg-zinc-600" />
                    <x-input-error class="mt-2" :messages="$errors->get('image')" />
                </div>

                <div>
                    <x-input-label for="notes" :value="__('Notes')" />
                    <textarea id="notes" name="notes" rows="2" class="mt-1 block w-full rounded-md border-zinc-700 bg-zinc-800 text-zinc-100 placeholder-zinc-500"></textarea>
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button type="button" @click="open = false">{{ __('Cancel') }}</x-secondary-button>
                <x-primary-button>{{ __('Add Item') }}</x-primary-button>
            </div>
        </form>
    </div>
</div>
