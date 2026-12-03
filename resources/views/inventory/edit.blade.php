<x-app-layout>
    <x-slot name="title">{{ __('Edit Inventory') }}</x-slot>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">
            {{ __('Edit Inventory Item') }}
        </h2>
    </x-slot>

    @include('inventory.partials.nav')

    <div
        x-data="{
            type: '{{ $item->product_id ? 'product' : 'ingredient' }}',
            unit: @js(old('unit', $item->unit ?? '')),
            ingredientUnits: @js($ingredients->mapWithKeys(fn ($i) => [$i->id => $i->unit ?? ''])),
            productUnits: @js($products->mapWithKeys(fn ($p) => [$p->id => $p->ingredient?->unit ?? ''])),
        }"
        class="bg-zinc-900 rounded-xl border border-zinc-800 p-6 max-w-2xl"
    >
        <form method="POST" action="{{ route('inventory.update', $item) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <input type="hidden" name="type" :value="type">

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
                <div x-show="type === 'ingredient'">
                    <div>
                        <x-input-label for="ingredient_id" :value="__('Ingredient')" />
                        <select id="ingredient_id" name="ingredient_id"
                            @change="const d = ingredientUnits[$event.target.value] ?? ''; if (!unit && d) unit = d"
                            class="mt-1 block w-full rounded-md border-zinc-700 bg-zinc-800 text-zinc-100" :required="type === 'ingredient'" :disabled="type !== 'ingredient'">
                            <option value="">— Select ingredient —</option>
                            @foreach ($ingredients as $ing)
                                <option value="{{ $ing->id }}" @selected($item->ingredient_id === $ing->id)>{{ $ing->name }}{{ $ing->category ? ' · '.$ing->category->name : '' }}</option>
                            @endforeach
                        </select>
                        <x-input-error class="mt-2" :messages="$errors->get('ingredient_id')" />
                    </div>
                </div>

                <div x-show="type === 'product'">
                    <div>
                        <x-input-label for="product_id" :value="__('Product')" />
                        <select id="product_id" name="product_id"
                            @change="const d = productUnits[$event.target.value] ?? ''; if (!unit && d) unit = d"
                            class="mt-1 block w-full rounded-md border-zinc-700 bg-zinc-800 text-zinc-100" :required="type === 'product'" :disabled="type !== 'product'">
                            <option value="">— Select product —</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}" @selected($item->product_id === $product->id)>{{ $product->name }}{{ $product->brand ? ' · '.$product->brand : '' }}</option>
                            @endforeach
                        </select>
                        <x-input-error class="mt-2" :messages="$errors->get('product_id')" />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="quantity" :value="__('Quantity')" />
                        <x-text-input id="quantity" name="quantity" type="number" step="any" min="0" class="mt-1 block w-full"
                            value="{{ old('quantity', $item->quantity) }}" />
                    </div>
                    <div>
                        <x-input-label for="unit" :value="__('Unit')" />
                        <x-text-input id="unit" name="unit" type="text" x-model="unit" class="mt-1 block w-full"
                            value="{{ old('unit', $item->unit) }}" list="unit-suggestions" />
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
                        <x-text-input id="expiration_date" name="expiration_date" type="date" class="mt-1 block w-full"
                            value="{{ old('expiration_date', $item->expiration_date?->format('Y-m-d')) }}" />
                    </div>
                    <div>
                        <x-input-label for="location" :value="__('Location (optional)')" />
                        <select id="location" name="location" class="mt-1 block w-full rounded-md border-zinc-700 bg-zinc-800 text-zinc-100">
                            <option value="">— None —</option>
                            @foreach ($locations ?? \App\Models\InventoryItem::LOCATIONS as $key => $label)
                                <option value="{{ $key }}" @selected(old('location', $item->location) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <x-input-label :value="__('Image')" />
                    @if ($item->image)
                        @php $thumb = app(\App\Services\ImageService::class)->thumbPath($item->image); @endphp
                        <img src="{{ asset('storage/' . ($thumb ?? $item->image)) }}" alt="{{ $item->product->name ?? $item->ingredient->name ?? 'Item' }}" class="mt-2 h-28 w-28 object-cover rounded-lg border border-zinc-700">
                    @endif
                    <input id="image" name="image" type="file" accept="image/*"
                           class="mt-2 block w-full text-sm text-zinc-300 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:bg-zinc-700 file:text-zinc-200 hover:file:bg-zinc-600" />
                    <x-input-error class="mt-2" :messages="$errors->get('image')" />
                </div>

                <div>
                    <x-input-label for="notes" :value="__('Notes')" />
                    <textarea id="notes" name="notes" rows="2" class="mt-1 block w-full rounded-md border-zinc-700 bg-zinc-800 text-zinc-100 placeholder-zinc-500">{{ old('notes', $item->notes) }}</textarea>
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <a href="{{ route('inventory.index') }}">
                    <x-secondary-button type="button">{{ __('Cancel') }}</x-secondary-button>
                </a>
                <x-primary-button>{{ __('Save Changes') }}</x-primary-button>
            </div>
        </form>
    </div>
</x-app-layout>
