@php
    $initial = collect($ingredients ?? [])->map(function ($ri) {
        if (is_array($ri)) {
            return [
                'name' => $ri['name'] ?? '',
                'quantity' => $ri['quantity'] ?? '',
                'unit' => $ri['unit'] ?? '',
                'notes' => $ri['notes'] ?? '',
            ];
        }

        return [
            'name' => $ri->ingredient?->name ?? '',
            'quantity' => $ri->quantity,
            'unit' => $ri->unit ?? '',
            'notes' => $ri->notes ?? '',
        ];
    })->values()->all() ?: [['name' => '', 'quantity' => '', 'unit' => '', 'notes' => '']];
    $initialTags = $recipe ? implode(', ', $recipe->tags ?? []) : '';
    $initialInstructions = $recipe ? implode("\n", $recipe->instructions ?? []) : '';
@endphp

<div
    x-data="{
        ingredients: @js($initial),
        addIngredient() { this.ingredients.push({ name: '', quantity: '', unit: '', notes: '' }); },
        removeIngredient(i) { this.ingredients.splice(i, 1); },
        units: ['pcs','g','kg','ml','L','tsp','tbsp','cup','cloves','bundle','can','bottle'],
    }"
    class="space-y-6"
>
    <div class="grid sm:grid-cols-2 gap-4">
        <div class="sm:col-span-2">
            <x-input-label for="name" :value="__('Recipe Name')" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" value="{{ old('name', $recipe->name ?? '') }}" required />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="source_name" :value="__('Source / Version (optional)')" />
            <x-text-input id="source_name" name="source_name" type="text" maxlength="120" class="mt-1 block w-full"
                          value="{{ old('source_name', $recipe->source_name ?? '') }}"
                          placeholder="e.g. Panlasang Pinoy, Knorr PH, Mom's Version" />
            <x-input-error class="mt-2" :messages="$errors->get('source_name')" />
        </div>

        <div>
            <x-input-label for="source_url" :value="__('Source URL (optional)')" />
            <x-text-input id="source_url" name="source_url" type="url" class="mt-1 block w-full"
                          value="{{ old('source_url', $recipe->source_url ?? '') }}"
                          placeholder="https://..." />
            <x-input-error class="mt-2" :messages="$errors->get('source_url')" />
        </div>

        <div>
            <x-input-label for="servings" :value="__('Servings')" />
            <x-text-input id="servings" name="servings" type="number" min="1" class="mt-1 block w-full" value="{{ old('servings', $recipe->servings ?? '') }}" />
        </div>

        <div>
            <x-input-label for="image" :value="__('Image (optional)')" />
            @if ($recipe?->image)
                @php $thumb = app(\App\Services\ImageService::class)->thumbPath($recipe->image); @endphp
                <img src="{{ asset('storage/' . ($thumb ?? $recipe->image)) }}" alt="{{ $recipe->name }}" class="mt-2 h-20 w-20 object-cover rounded-lg border border-zinc-700">
            @endif
            <input id="image" name="image" type="file" accept="image/*"
                   class="mt-2 block w-full text-sm text-zinc-300 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:bg-zinc-700 file:text-zinc-200 hover:file:bg-zinc-600" />
            <x-input-error class="mt-2" :messages="$errors->get('image')" />
        </div>

        <div class="sm:col-span-2">
            <x-input-label for="description" :value="__('Description')" />
            <textarea id="description" name="description" rows="2" class="mt-1 block w-full rounded-md border-zinc-700 bg-zinc-800 text-zinc-100 placeholder-zinc-500">{{ old('description', $recipe->description ?? '') }}</textarea>
        </div>
    </div>

    <div>
        <div class="flex items-center justify-between mb-2">
            <x-input-label :value="__('Ingredients')" />
            <button type="button" @click="addIngredient()"
                class="text-sm font-medium text-emerald-400 hover:text-emerald-300">
                + Add Ingredient
            </button>
        </div>

        <datalist id="ingredient-suggestions">
            @foreach ($ingredientNames ?? [] as $ingName)
                <option value="{{ $ingName }}"></option>
            @endforeach
        </datalist>

        <div class="space-y-2">
            <template x-for="(ing, i) in ingredients" :key="i">
                <div class="flex flex-col sm:flex-row gap-2 p-2 rounded-lg bg-zinc-800/50 border border-zinc-800">
                    <input type="text" x-model="ingredients[i].name" :name="`ingredients[${i}][name]`" list="ingredient-suggestions" required placeholder="Ingredient" class="flex-1 rounded-md border-zinc-700 bg-zinc-800 text-zinc-100 placeholder-zinc-500 text-sm" />
                    <input type="number" step="any" min="0" x-model="ingredients[i].quantity" :name="`ingredients[${i}][quantity]`" placeholder="Qty" class="w-24 rounded-md border-zinc-700 bg-zinc-800 text-zinc-100 placeholder-zinc-500 text-sm" />
                    <input type="text" x-model="ingredients[i].unit" :name="`ingredients[${i}][unit]`" :list="`unit-list-${i}`" placeholder="Unit" class="w-24 rounded-md border-zinc-700 bg-zinc-800 text-zinc-100 placeholder-zinc-500 text-sm" />
                    <datalist :id="`unit-list-${i}`">
                        <template x-for="u in units" :key="u"><option :value="u"></option></template>
                    </datalist>
                    <input type="text" x-model="ingredients[i].notes" :name="`ingredients[${i}][notes]`" placeholder="Notes" class="flex-1 rounded-md border-zinc-700 bg-zinc-800 text-zinc-100 placeholder-zinc-500 text-sm" />
                    <button type="button" @click="removeIngredient(i)" x-show="ingredients.length > 1"
                        class="px-2 rounded-md text-zinc-400 hover:text-red-400 hover:bg-red-500/10" title="Remove">×</button>
                </div>
            </template>
        </div>
    </div>

    <div>
        <x-input-label for="instructions" :value="__('Instructions')" />
        <p class="text-xs text-zinc-500 mb-1">{{ __('One step per line, in order.') }}</p>
        <textarea id="instructions" name="instructions" rows="6" class="block w-full rounded-md border-zinc-700 bg-zinc-800 text-zinc-100 placeholder-zinc-500 font-mono text-sm">{{ old('instructions', $initialInstructions) }}</textarea>
    </div>

    <div>
        <x-input-label for="tags" :value="__('Tags')" />
        <x-text-input id="tags" name="tags" type="text" class="mt-1 block w-full" value="{{ old('tags', $initialTags) }}" placeholder="e.g. Filipino, Pork, Lunch" />
        <p class="text-xs text-zinc-500 mt-1">{{ __('Separate tags with commas.') }}</p>
    </div>
</div>
