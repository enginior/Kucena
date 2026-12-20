<x-app-layout>
    <x-slot name="title">{{ __('Recently Cooked') }}</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-white leading-tight">
                {{ __('Recently Cooked') }}
            </h2>
            <a href="{{ route('recipes.index') }}">
                <x-secondary-button type="button">Back to Recipes</x-secondary-button>
            </a>
        </div>
    </x-slot>

    @php
        $groups = $entries->getCollection()->groupBy(fn ($entry) => $entry->cooked_at->toDateString());

        $dayLabel = function ($date) {
            $day = \Carbon\Carbon::parse($date);

            return match (true) {
                $day->isToday() => 'Today',
                $day->isYesterday() => 'Yesterday',
                default => $day->format('l, M j, Y'),
            };
        };
    @endphp

    @if ($entries->isEmpty())
        <div class="bg-zinc-900 rounded-xl border border-zinc-800 p-8 text-center">
            <div class="mx-auto mb-4 h-14 w-14 rounded-2xl bg-emerald-500/10 flex items-center justify-center">
                <svg class="h-7 w-7 text-emerald-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.362 5.214A8.252 8.252 0 0112 21 8.25 8.25 0 016.038 7.048 8.287 8.287 0 009 9.6a8.983 8.983 0 013.361-6.867 8.21 8.21 0 003 2.48z" /></svg>
            </div>
            <h3 class="text-lg font-semibold text-white">Nothing cooked yet</h3>
            <p class="mt-2 text-sm text-zinc-400 max-w-md mx-auto">
                Open a recipe and hit <span class="text-emerald-400 font-medium">Cook now</span> to start building your cooking history.
            </p>
            <div class="mt-5">
                <a href="{{ route('recipes.index') }}">
                    <x-primary-button type="button">Browse Recipes</x-primary-button>
                </a>
            </div>
        </div>
    @else
        <div class="space-y-8">
            @foreach ($groups as $date => $dayEntries)
                <section>
                    <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-zinc-500">
                        {{ $dayLabel($date) }}
                        <span class="ml-1 text-zinc-600">· {{ $dayEntries->count() }} {{ Str::plural('meal', $dayEntries->count()) }}</span>
                    </h3>

                    <div class="space-y-3">
                        @foreach ($dayEntries as $entry)
                            @php
                                $recipe = $entry->recipe;
                                $thumb = $recipe?->image ? app(\App\Services\ImageService::class)->thumbPath($recipe->image) : null;
                            @endphp

                            <div class="flex items-center gap-4 rounded-xl border border-zinc-800 bg-zinc-900 p-4">
                                <div class="h-12 w-12 shrink-0 overflow-hidden rounded-lg bg-zinc-800/60 flex items-center justify-center">
                                    @if ($recipe?->image)
                                        <img src="{{ asset('storage/' . ($thumb ?? $recipe->image)) }}" alt="" class="h-12 w-12 object-cover">
                                    @else
                                        <svg class="h-6 w-6 text-zinc-600" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" /></svg>
                                    @endif
                                </div>

                                <div class="min-w-0 flex-1">
                                    @if ($recipe)
                                        <a href="{{ route('recipes.show', $recipe) }}" class="truncate font-medium text-white hover:text-emerald-400">
                                            {{ $recipe->name }}
                                        </a>
                                        @if ($recipe->source_name)
                                            <span class="ml-1.5 text-xs text-zinc-400">· {{ $recipe->source_name }}</span>
                                        @endif
                                    @else
                                        <span class="truncate font-medium text-zinc-400">Deleted recipe</span>
                                    @endif

                                    <div class="text-sm text-zinc-500">
                                        {{ $entry->cooked_at->format('g:i A') }}
                                        @if ($recipe?->servings)
                                            · Serves {{ $recipe->servings }}
                                        @endif
                                    </div>
                                </div>

                                @if ($recipe)
                                    <a href="{{ route('recipes.show', $recipe) }}"
                                       class="shrink-0 rounded-lg px-3 py-1.5 text-sm text-zinc-300 transition hover:bg-zinc-800 hover:text-white">
                                        View recipe
                                    </a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>

        @if ($entries->hasPages())
            <div class="mt-6">
                {{ $entries->links() }}
            </div>
        @endif
    @endif
</x-app-layout>
