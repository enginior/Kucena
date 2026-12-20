<x-app-layout>
    <x-slot name="title">{{ __('Recipes') }}</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-white leading-tight">
                {{ __('Recipes') }}
            </h2>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('cooked.index') }}">
                    <x-secondary-button type="button">Recently Cooked</x-secondary-button>
                </a>
                <a href="{{ route('recipes.import.create') }}">
                    <x-secondary-button type="button">Import from URL</x-secondary-button>
                </a>
                <a href="{{ route('recipes.create') }}">
                    <x-primary-button type="button">+ New Recipe</x-primary-button>
                </a>
            </div>
        </div>
    </x-slot>

    @if (session('status'))
        <div class="mb-4 p-3 rounded-lg bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm">
            {{ session('status') }}
        </div>
    @endif

    <div class="mb-6 flex flex-wrap items-center gap-3">
        <x-search-bar :action="route('recipes.index')" :hidden="['filter' => $filter]" placeholder="Search recipes…" />
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('recipes.index', ['filter' => 'all', 'q' => request('q')]) }}"
               class="px-3 py-1.5 rounded-full text-sm border transition {{ $filter === 'all' ? 'bg-emerald-500/15 border-emerald-500/40 text-emerald-300' : 'bg-zinc-900 border-zinc-800 text-zinc-400 hover:border-zinc-700' }}">
                All Recipes
            </a>
            <a href="{{ route('recipes.index', ['filter' => 'suggested', 'q' => request('q')]) }}"
               class="px-3 py-1.5 rounded-full text-sm border transition {{ $filter === 'suggested' ? 'bg-emerald-500/15 border-emerald-500/40 text-emerald-300' : 'bg-zinc-900 border-zinc-800 text-zinc-400 hover:border-zinc-700' }}">
                Suggested
            </a>
            <a href="{{ route('recipes.index', ['filter' => 'favorites', 'q' => request('q')]) }}"
               class="px-3 py-1.5 rounded-full text-sm border transition {{ $filter === 'favorites' ? 'bg-amber-500/15 border-amber-500/40 text-amber-300' : 'bg-zinc-900 border-zinc-800 text-zinc-400 hover:border-zinc-700' }}">
                ★ Favorites
            </a>
            <a href="{{ route('recipes.index', ['filter' => 'ready', 'q' => request('q')]) }}"
               class="px-3 py-1.5 rounded-full text-sm border transition {{ $filter === 'ready' ? 'bg-emerald-500/15 border-emerald-500/40 text-emerald-300' : 'bg-zinc-900 border-zinc-800 text-zinc-400 hover:border-zinc-700' }}">
                ✓ Ready to Cook
            </a>
            <a href="{{ route('recipes.index', ['filter' => 'almost', 'q' => request('q')]) }}"
               class="px-3 py-1.5 rounded-full text-sm border transition {{ $filter === 'almost' ? 'bg-amber-500/15 border-amber-500/40 text-amber-300' : 'bg-zinc-900 border-zinc-800 text-zinc-400 hover:border-zinc-700' }}">
                ~ Almost Ready
            </a>
        </div>
    </div>

    @if ($recipes->isEmpty())
        <div class="bg-zinc-900 rounded-xl border border-zinc-800 p-8 text-center">
            <div class="mx-auto mb-4 h-14 w-14 rounded-2xl bg-emerald-500/10 flex items-center justify-center">
                <svg class="h-7 w-7 text-emerald-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" /></svg>
            </div>
            <h3 class="text-lg font-semibold text-white">
                @if (request()->filled('q'))
                    No recipes match "{{ request('q') }}"
                @elseif ($filter === 'suggested')
                    No recipe suggestions right now
                @elseif ($filter === 'favorites')
                    No favorites yet
                @elseif ($filter === 'ready')
                    Nothing ready to cook
                @elseif ($filter === 'almost')
                    No almost-ready recipes
                @else
                    No recipes yet
                @endif
            </h3>
            <p class="mt-2 text-sm text-zinc-400 max-w-md mx-auto">
                @if (request()->filled('q'))
                    Try a different search term or browse all recipes.
                @elseif ($filter === 'favorites')
                    Star the recipes you cook most so they are easy to find later.
                @elseif ($filter === 'all')
                    Create your first recipe to start tracking ingredient availability.
                @else
                    Keep your inventory stocked and check back here to see what you can cook.
                @endif
            </p>
            @if ($filter !== 'all')
                <div class="mt-5">
                    <a href="{{ route('recipes.index') }}">
                        <x-secondary-button type="button">Show All Recipes</x-secondary-button>
                    </a>
                </div>
            @else
                <div class="mt-5">
                    <a href="{{ route('recipes.create') }}">
                        <x-primary-button type="button">Create a Recipe</x-primary-button>
                    </a>
                </div>
            @endif
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($recipes as $recipe)
                @php
                    $status = $statuses[$recipe->id] ?? 'unknown';
                    $statusMap = [
                        'ready' => ['bg-emerald-500/10 text-emerald-300 border-emerald-500/30', '✓ Ready to Cook'],
                        'almost' => ['bg-amber-500/10 text-amber-300 border-amber-500/30', '~ Almost Ready'],
                        'not-ready' => ['bg-red-500/10 text-red-300 border-red-500/30', '✗ Missing items'],
                    ];
                    [$statusCls, $statusLabel] = $statusMap[$status] ?? [null, null];
                @endphp
                <div class="relative">
                    <a href="{{ route('recipes.show', $recipe) }}"
                       class="group block bg-zinc-900 rounded-xl border overflow-hidden hover:border-zinc-700 transition {{ $recipe->is_favorite ? 'border-amber-500/30' : 'border-zinc-800' }}">
                    @if ($recipe->image)
                        @php $thumb = app(\App\Services\ImageService::class)->thumbPath($recipe->image); @endphp
                        <div class="h-36 w-full overflow-hidden">
                            <img src="{{ asset('storage/' . ($thumb ?? $recipe->image)) }}" alt="{{ $recipe->name }}" class="h-full w-full object-cover group-hover:scale-105 transition duration-300">
                        </div>
                    @else
                        <div class="h-36 w-full bg-zinc-800/60 flex items-center justify-center">
                            <svg class="h-10 w-10 text-zinc-600" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" /></svg>
                        </div>
                    @endif
                    <div class="p-4">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="font-semibold text-white truncate">{{ $recipe->name }}</h3>
                            @if ($statusLabel)
                                <span class="text-xs px-2 py-0.5 rounded-full border shrink-0 {{ $statusCls }}">{{ $statusLabel }}</span>
                            @endif
                        </div>
                        @if ($recipe->source_name)
                            <p class="mt-0.5 text-xs font-medium text-emerald-400/90 truncate">{{ $recipe->source_name }}</p>
                        @endif
                        <p class="mt-1 text-sm text-zinc-400 line-clamp-2">
                            {{ $recipe->description ?: 'No description.' }}
                        </p>
                        <div class="mt-3 flex items-center gap-2 text-xs text-zinc-500">
                            <span>{{ $recipe->recipe_ingredients_count }} ingredient(s)</span>
                            @if ($recipe->servings)
                                <span>·</span>
                                <span>Serves {{ $recipe->servings }}</span>
                            @endif
                        </div>
                        @if (! empty($suggestions[$recipe->id]['expiring_matches'] ?? []))
                            <div class="mt-2">
                                <span class="inline-block text-xs px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-300 border border-amber-500/30">
                                    Uses expiring: {{ implode(', ', array_slice($suggestions[$recipe->id]['expiring_matches'], 0, 3)) }}
                                </span>
                            </div>
                        @endif
                        @if ($recipe->tags)
                            <div class="mt-2 flex flex-wrap gap-1">
                                @foreach (array_slice($recipe->tags, 0, 3) as $tag)
                                    <span class="text-xs px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-300">{{ $tag }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    </a>

                    <form method="POST" action="{{ route('recipes.favorite', $recipe) }}" class="absolute right-2 top-2 z-10">
                        @csrf
                        <button type="submit"
                                title="{{ $recipe->is_favorite ? 'Remove from favorites' : 'Add to favorites' }}"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-full border backdrop-blur transition {{ $recipe->is_favorite ? 'border-amber-500/40 bg-zinc-900/80 text-amber-400 hover:text-amber-300' : 'border-zinc-700/70 bg-zinc-900/70 text-zinc-400 hover:text-amber-300' }}">
                            <svg class="h-4 w-4" fill="{{ $recipe->is_favorite ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602c-.38-.325-.178-.948.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" /></svg>
                        </button>
                    </form>
                </div>
            @endforeach
        </div>

        @if ($recipes->hasPages())
            <div class="mt-8 flex justify-center">
                {{ $recipes->links() }}
            </div>
        @endif
    @endif
</x-app-layout>
