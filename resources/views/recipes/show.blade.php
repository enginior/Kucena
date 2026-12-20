<x-app-layout>
    <x-slot name="title">{{ $recipe->name }}</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-2xl text-white leading-tight">
                    {{ $recipe->name }}
                </h2>
                @if ($recipe->source_name || $recipe->source_url)
                    <div class="mt-1 flex flex-wrap items-center gap-2 text-sm text-zinc-400">
                        @if ($recipe->source_name)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-zinc-800 text-zinc-300 text-xs font-medium">
                                {{ $recipe->source_name }}
                            </span>
                        @endif
                        @if ($recipe->source_url)
                            <a href="{{ $recipe->source_url }}" target="_blank" rel="noopener noreferrer"
                               class="text-xs text-emerald-400 hover:text-emerald-300 transition">
                                Original recipe ↗
                            </a>
                        @endif
                    </div>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <form method="POST" action="{{ route('recipes.cook', $recipe) }}"
                      x-data="{ scale: 1 }"
                      @recipe-scale.window="scale = $event.detail"
                      @submit.prevent="$store.confirm.ask({
                          title: 'Cook this recipe?',
                          message: $refs.deduct.checked
                              ? 'Ingredients will be deducted from inventory.'
                              : 'Inventory will not change.',
                          confirmLabel: 'Cook now',
                          tone: 'primary',
                      }).then(ok => ok && $el.submit())"
                      class="flex items-center gap-2 rounded-lg border border-zinc-800 bg-zinc-900 px-3 py-1.5">
                    @csrf
                    <input type="hidden" name="scale" :value="scale">
                    <label class="inline-flex items-center gap-2 text-xs text-zinc-400">
                        <input type="checkbox" name="deduct" value="1" x-ref="deduct" checked
                               class="rounded border-zinc-600 bg-zinc-800 text-emerald-500 focus:ring-emerald-500">
                        Deduct stock
                    </label>
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 rounded-md bg-emerald-600 px-3 py-1.5 text-sm font-medium text-white transition hover:bg-emerald-500">
                        Cook now
                    </button>
                </form>
                <a href="{{ route('recipes.edit', $recipe) }}">
                    <x-secondary-button type="button">{{ __('Edit') }}</x-secondary-button>
                </a>
                <form method="POST" action="{{ route('recipes.favorite', $recipe) }}">
                    @csrf
                    <x-secondary-button type="submit" class="gap-1.5 {{ $recipe->is_favorite ? 'text-amber-300' : '' }}">
                        <svg class="h-3.5 w-3.5" fill="{{ $recipe->is_favorite ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602c-.38-.325-.178-.948.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" /></svg>
                        {{ $recipe->is_favorite ? 'Favorited' : 'Favorite' }}
                    </x-secondary-button>
                </form>
                <form method="POST" action="{{ route('recipes.destroy', $recipe) }}" x-data
                      @submit.prevent="$store.confirm.ask({
                          title: 'Delete this recipe?',
                          message: 'Its ingredient list and meal plan entries will be removed too.',
                          confirmLabel: 'Delete',
                      }).then(ok => ok && $el.submit())">
                    @csrf
                    @method('DELETE')
                    <x-danger-button type="submit">{{ __('Delete') }}</x-danger-button>
                </form>
            </div>
        </div>
    </x-slot>

    @if (session('status'))
        <div class="mb-4 p-3 rounded-lg bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm">
            {{ session('status') }}
        </div>
    @endif

    @if (session('warning'))
        <div class="mb-4 p-3 rounded-lg bg-amber-500/10 border border-amber-500/30 text-amber-300 text-sm">
            {{ session('warning') }}
        </div>
    @endif

    <div
        x-data="{
            baseServings: {{ (int) ($recipe->servings ?: 1) }},
            servings: {{ (int) ($recipe->servings ?: 1) }},
            get scale() { return this.servings / this.baseServings; },
            setServings(n) {
                this.servings = Math.max(1, Math.min(50, n));
                $dispatch('recipe-scale', this.scale);
            },
            formatQty(qty) {
                const scaled = Math.round(Number(qty) * this.scale * 1000) / 1000;
                return Number.isInteger(scaled) ? String(scaled) : String(parseFloat(scaled.toFixed(2)));
            },
        }"
        class="max-w-3xl space-y-6"
    >
        @if ($recipe->image)
            <div class="rounded-xl overflow-hidden border border-zinc-800">
                <img src="{{ asset('storage/' . $recipe->image) }}" alt="{{ $recipe->name }}" class="w-full max-h-80 object-cover">
            </div>
        @endif

        <div class="bg-zinc-900 rounded-xl border border-zinc-800 p-6">
            @if ($recipe->description)
                <p class="text-zinc-300 leading-relaxed">{{ $recipe->description }}</p>
            @endif

            <div class="mt-3 flex flex-wrap items-center gap-3 text-sm text-zinc-400">
                @if ($recipe->servings)
                    <div class="inline-flex items-center gap-2 rounded-full bg-zinc-800 px-3 py-1">
                        <span>Serves</span>
                        <button type="button" @click="setServings(servings - 1)" :disabled="servings <= 1"
                                class="h-5 w-5 rounded-full bg-zinc-700 text-zinc-200 hover:bg-zinc-600 disabled:opacity-40 flex items-center justify-center text-xs">−</button>
                        <span class="font-semibold text-white tabular-nums" x-text="servings">{{ $recipe->servings }}</span>
                        <button type="button" @click="setServings(servings + 1)"
                                class="h-5 w-5 rounded-full bg-zinc-700 text-zinc-200 hover:bg-zinc-600 flex items-center justify-center text-xs">+</button>
                        <button type="button" x-show="servings !== baseServings" x-cloak @click="setServings(baseServings)"
                                class="text-xs text-emerald-400 hover:text-emerald-300 ml-1">Reset</button>
                    </div>
                @endif
                @foreach ($recipe->tags ?? [] as $tag)
                    <span class="px-3 py-1 rounded-full bg-emerald-500/10 text-emerald-300">{{ $tag }}</span>
                @endforeach
            </div>

            @if ($recipe->cooked_entries_count > 0)
                <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-zinc-800 pt-4 text-sm text-zinc-400">
                    <svg class="h-4 w-4 text-emerald-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.362 5.214A8.252 8.252 0 0112 21 8.25 8.25 0 016.038 7.048 8.287 8.287 0 009 9.6a8.983 8.983 0 013.361-6.867 8.21 8.21 0 003 2.48z" /></svg>
                    <span>
                        Cooked {{ $recipe->cooked_entries_count }} {{ Str::plural('time', $recipe->cooked_entries_count) }}
                        @if ($recipe->latestCookedEntry)
                            · last {{ $recipe->latestCookedEntry->cooked_at->diffForHumans() }}
                        @endif
                    </span>
                    <a href="{{ route('cooked.index') }}" class="text-emerald-400 hover:text-emerald-300">
                        View history
                    </a>
                </div>
            @endif
        </div>

        @if ($availability['total'] > 0)
            <div class="bg-zinc-900 rounded-xl border border-zinc-800 p-6">
                <h3 class="font-semibold text-white mb-1">Ingredient Availability</h3>
                <p class="text-sm text-zinc-400 mb-4">
                    <span class="text-emerald-400 font-medium">{{ $availability['available_count'] }}</span> / {{ $availability['total'] }} ingredients available
                </p>
                <ul class="space-y-2">
                    @foreach ($availability['ingredients'] as $ing)
                        @php
                            $map = [
                                'available' => ['bg-emerald-500/10 text-emerald-300 border-emerald-500/30', '✓ Available'],
                                'insufficient' => ['bg-amber-500/10 text-amber-300 border-amber-500/30', '⚠ Insufficient'],
                                'missing' => ['bg-red-500/10 text-red-300 border-red-500/30', '✗ Missing'],
                                'manual' => ['bg-sky-500/10 text-sky-300 border-sky-500/30', '? Review'],
                            ];
                            [$cls, $label] = $map[$ing['status']] ?? $map['manual'];
                        @endphp
                        <li class="flex items-center justify-between gap-3 p-3 rounded-lg bg-zinc-800/40 border border-zinc-800">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="text-xs px-2 py-0.5 rounded-full border shrink-0 {{ $cls }}">{{ $label }}</span>
                                <span class="font-medium text-white truncate">{{ $ing['name'] }}</span>
                            </div>
                            <span class="text-sm text-zinc-400 shrink-0">
                                <span x-text="formatQty({{ (float) $ing['required_quantity'] }})">{{ $ing['required_quantity'] }}</span> {{ $ing['required_unit'] }}
                                @if ($ing['status'] === 'insufficient')
                                    <span class="text-zinc-600">(have ~{{ number_format($ing['available_quantity'], 3) }} {{ $ing['required_unit'] }})</span>
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-zinc-900 rounded-xl border border-zinc-800 p-6">
            <h3 class="font-semibold text-white mb-4">Ingredients</h3>
            <ul class="space-y-2">
                @foreach ($recipe->recipeIngredients as $ri)
                    <li class="flex items-baseline justify-between gap-3">
                        <span class="text-zinc-300">
                            {{ $ri->ingredient->name }}
                            @if ($ri->notes)
                                <span class="text-zinc-500 text-sm">— {{ $ri->notes }}</span>
                            @endif
                        </span>
                        <span class="text-sm text-zinc-400 shrink-0">
                            <span x-text="formatQty({{ (float) $ri->quantity }})">{{ $ri->quantity }}</span> {{ $ri->unit }}
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>

        @if ($recipe->instructions)
            <div class="bg-zinc-900 rounded-xl border border-zinc-800 p-6">
                <h3 class="font-semibold text-white mb-4">Instructions</h3>
                <ol class="space-y-3">
                    @foreach ($recipe->instructions as $i => $step)
                        <li class="flex gap-3">
                            <span class="shrink-0 h-6 w-6 rounded-full bg-emerald-500/15 text-emerald-300 text-sm flex items-center justify-center">{{ $i + 1 }}</span>
                            <span class="text-zinc-300 leading-relaxed">{{ $step }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>
        @endif
    </div>
</x-app-layout>
