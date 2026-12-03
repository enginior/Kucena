<div
    x-data="{
        open: false,
        type: 'ingredient',
        quickCreate: {{ $ingredients->isEmpty() ? 'true' : 'false' }},
        unit: '',
        ingredientUnits: @js($ingredients->mapWithKeys(fn ($i) => [$i->id => $i->unit ?? ''])),
        productUnits: @js($products->mapWithKeys(fn ($p) => [$p->id => $p->ingredient?->unit ?? ''])),
    }"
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
            <input type="hidden" name="quick_create" :value="quickCreate ? 1 : 0">

            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-white">Add to Inventory</h3>
                <button type="button" @click="open = false" class="text-zinc-400 hover:text-zinc-200">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <!-- Type tabs -->
            <div class="grid grid-cols-2 gap-1 p-1 bg-zinc-800 rounded-lg mb-5">
                <button type="button" @click="type = 'ingredient'; if ({{ $ingredients->isEmpty() ? 'true' : 'false' }}) quickCreate = true"
                    class="py-2 text-sm font-medium rounded-md transition"
                    :class="type === 'ingredient' ? 'bg-emerald-600 text-white' : 'text-zinc-400'">
                    Fresh / Ingredient
                </button>
                <button type="button" @click="type = 'product'; if ({{ $products->isEmpty() ? 'true' : 'false' }}) quickCreate = true"
                    class="py-2 text-sm font-medium rounded-md transition"
                    :class="type === 'product' ? 'bg-emerald-600 text-white' : 'text-zinc-400'">
                    Packaged / Product
                </button>
            </div>

            <div class="space-y-4">
                <!-- Fresh ingredient picker / quick create -->
                <div x-show="type === 'ingredient'" class="space-y-3">
                    <div class="flex items-center justify-between">
                        <x-input-label for="ingredient_id" :value="__('Ingredient')" />
                        @if ($ingredients->isNotEmpty())
                            <button type="button" @click="quickCreate = !quickCreate"
                                class="text-xs font-medium text-emerald-400 hover:text-emerald-300"
                                x-text="quickCreate ? 'Pick existing ingredient' : '+ Create new ingredient'">
                            </button>
                        @endif
                    </div>

                    @if ($ingredients->isNotEmpty())
                        <div x-show="!quickCreate">
                            <select id="ingredient_id" name="ingredient_id"
                                @change="const d = ingredientUnits[$event.target.value] ?? ''; if (d) unit = d"
                                class="block w-full rounded-md border-zinc-700 bg-zinc-800 text-zinc-100" :required="type === 'ingredient' && !quickCreate" :disabled="type !== 'ingredient' || quickCreate">
                                <option value="">— Select ingredient —</option>
                                @foreach ($ingredients as $ing)
                                    <option value="{{ $ing->id }}">{{ $ing->name }}{{ $ing->category ? ' · '.$ing->category->name : '' }}</option>
                                @endforeach
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('ingredient_id')" />
                        </div>
                    @endif

                    <div x-show="quickCreate" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <x-input-label for="quick_ingredient_name" :value="__('New Ingredient Name')" />
                            <x-text-input id="quick_ingredient_name" name="name" type="text" class="mt-1 block w-full" placeholder="e.g. Tomato"
                                x-bind:required="type === 'ingredient' && quickCreate"
                                x-bind:disabled="!(type === 'ingredient' && quickCreate)" />
                            <x-input-error class="mt-2" :messages="$errors->get('name')" />
                        </div>
                        <div>
                            <x-input-label for="quick_ingredient_category_id" :value="__('Category (optional)')" />
                            <select id="quick_ingredient_category_id" name="category_id" class="mt-1 block w-full rounded-md border-zinc-700 bg-zinc-800 text-zinc-100"
                                x-bind:disabled="!(type === 'ingredient' && quickCreate)">
                                <option value="">— None —</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Packaged product picker / quick create -->
                <div x-show="type === 'product'" class="space-y-3">
                    <div class="flex items-center justify-between">
                        <x-input-label for="product_id" :value="__('Product')" />
                        @if ($products->isNotEmpty())
                            <button type="button" @click="quickCreate = !quickCreate"
                                class="text-xs font-medium text-sky-400 hover:text-sky-300"
                                x-text="quickCreate ? 'Pick existing product' : '+ Create new product'">
                            </button>
                        @endif
                    </div>

                    @if ($products->isNotEmpty())
                        <div x-show="!quickCreate">
                            <select id="product_id" name="product_id"
                                @change="const d = productUnits[$event.target.value] ?? ''; if (d) unit = d"
                                class="block w-full rounded-md border-zinc-700 bg-zinc-800 text-zinc-100" :required="type === 'product' && !quickCreate" :disabled="type !== 'product' || quickCreate">
                                <option value="">— Select product —</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}">{{ $product->name }}{{ $product->brand ? ' · '.$product->brand : '' }}</option>
                                @endforeach
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('product_id')" />
                        </div>
                    @endif

                    <div x-show="quickCreate" class="space-y-3">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <x-input-label for="quick_product_name" :value="__('Product Name')" />
                                <x-text-input id="quick_product_name" name="product_name" type="text" class="mt-1 block w-full" placeholder="e.g. Silver Swan Soy Sauce"
                                    x-bind:required="type === 'product' && quickCreate"
                                    x-bind:disabled="!(type === 'product' && quickCreate)" />
                                <x-input-error class="mt-2" :messages="$errors->get('product_name')" />
                            </div>
                            <div>
                                <x-input-label for="quick_product_brand" :value="__('Brand (optional)')" />
                                <x-text-input id="quick_product_brand" name="brand" type="text" class="mt-1 block w-full" placeholder="e.g. Silver Swan"
                                    x-bind:disabled="!(type === 'product' && quickCreate)" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <x-input-label for="quick_product_category_id" :value="__('Category (optional)')" />
                                <select id="quick_product_category_id" name="category_id" class="mt-1 block w-full rounded-md border-zinc-700 bg-zinc-800 text-zinc-100"
                                    x-bind:disabled="!(type === 'product' && quickCreate)">
                                    <option value="">— None —</option>
                                    @foreach ($categories as $cat)
                                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <x-input-label for="quick_product_ingredient_id" :value="__('Generic Ingredient')" />
                                <select id="quick_product_ingredient_id" name="ingredient_id"
                                    @change="const d = ingredientUnits[$event.target.value] ?? ''; if (!unit && d) unit = d"
                                    class="mt-1 block w-full rounded-md border-zinc-700 bg-zinc-800 text-zinc-100"
                                    x-bind:disabled="!(type === 'product' && quickCreate)">
                                    <option value="">— None —</option>
                                    @foreach ($ingredients as $ing)
                                        <option value="{{ $ing->id }}">{{ $ing->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <x-input-label for="quick_product_package_size" :value="__('Package Size (optional)')" />
                                <x-text-input id="quick_product_package_size" name="package_size" type="text" class="mt-1 block w-full" placeholder="e.g. 320 ml"
                                    x-bind:disabled="!(type === 'product' && quickCreate)" />
                            </div>
                            <div>
                                <x-input-label for="quick_product_barcode" :value="__('Barcode (optional)')" />
                                <x-text-input id="quick_product_barcode" name="barcode" type="text" class="mt-1 block w-full" placeholder="Optional"
                                    x-bind:disabled="!(type === 'product' && quickCreate)" />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Shared stock fields -->
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="quantity" :value="__('Quantity')" />
                        <x-text-input id="quantity" name="quantity" type="number" step="any" min="0" class="mt-1 block w-full" placeholder="0" />
                    </div>
                    <div>
                        <x-input-label for="unit" :value="__('Unit')" />
                        <x-text-input id="unit" name="unit" type="text" x-model="unit" class="mt-1 block w-full" placeholder="pcs / g / ml" list="unit-suggestions" />
                        <datalist id="unit-suggestions">
                            <option value="pcs"></option>
                            <option value="piece"></option>
                            <option value="g"></option>
                            <option value="kg"></option>
                            <option value="ml"></option>
                            <option value="L"></option>
                            <option value="tsp"></option>
                            <option value="tbsp"></option>
                            <option value="cup"></option>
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
                    <div>
                        <x-input-label for="location" :value="__('Location (optional)')" />
                        <select id="location" name="location" class="mt-1 block w-full rounded-md border-zinc-700 bg-zinc-800 text-zinc-100">
                            <option value="">— None —</option>
                            @foreach ($locations ?? \App\Models\InventoryItem::LOCATIONS as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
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
