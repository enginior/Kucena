<x-app-layout>
    <x-slot name="title">{{ __('Meal Plan') }}</x-slot>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">
            {{ __('Meal Plan') }}
        </h2>
    </x-slot>

    <div
        x-data="{
            showSnacks: {{ ($hasSnacks ?? false) ? 'true' : 'false' }},
            picker: { open: false, date: '', type: '', query: '' },
            openPicker(date, type) {
                this.picker.date = date;
                this.picker.type = type;
                this.picker.query = '';
                this.picker.open = true;
                this.$nextTick(() => this.$refs.pickerSearch?.focus());
            },
        }"
        class="space-y-4"
    >
        @if (session('status'))
            <div class="p-3 rounded-lg bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm">
                {{ session('status') }}
            </div>
        @endif

        @if (session('warning'))
            <div class="p-3 rounded-lg bg-amber-500/10 border border-amber-500/30 text-amber-300 text-sm">
                {{ session('warning') }}
            </div>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <a href="{{ route('meal-plan.index', ['week' => $prevWeek->format('Y-m-d')]) }}"
                   class="p-2 rounded-lg bg-zinc-800 hover:bg-zinc-700 text-zinc-300 transition" title="Previous week">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" /></svg>
                </a>
                <div class="text-center">
                    <span class="text-zinc-100 font-semibold">
                        {{ $weekStart->format('M j') }} – {{ $weekStart->copy()->addDays(6)->format('M j, Y') }}
                    </span>
                    @if ($isCurrentWeek)
                        <span class="ml-2 text-xs px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-300">This Week</span>
                    @else
                        <a href="{{ route('meal-plan.index') }}" class="ml-2 text-xs px-2 py-0.5 rounded-full bg-zinc-800 text-zinc-300 hover:bg-zinc-700">Today</a>
                    @endif
                </div>
                <a href="{{ route('meal-plan.index', ['week' => $nextWeek->format('Y-m-d')]) }}"
                   class="p-2 rounded-lg bg-zinc-800 hover:bg-zinc-700 text-zinc-300 transition" title="Next week">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" /></svg>
                </a>
            </div>

            <div class="flex items-center gap-3">
                <button type="button" @click="showSnacks = !showSnacks"
                        class="text-xs px-3 py-1.5 rounded-lg border transition"
                        :class="showSnacks ? 'bg-emerald-500/15 border-emerald-500/40 text-emerald-300' : 'bg-zinc-900 border-zinc-800 text-zinc-400 hover:border-zinc-700'">
                    Snacks / Merienda
                </button>
                @if ($recipes->isEmpty())
                    <a href="{{ route('recipes.create') }}" class="text-sm font-medium text-emerald-400 hover:text-emerald-300">+ Create a recipe first</a>
                @endif
            </div>
        </div>

        @php
            $bySlot = [];
            foreach ($plans as $plan) {
                $key = $plan->meal_date->format('Y-m-d').'|'.$plan->meal_type;
                $bySlot[$key] = $plan;
            }
            $mealTypes = [
                'breakfast' => ['Breakfast', '☕'],
                'lunch' => ['Lunch', '🍱'],
                'dinner' => ['Dinner', '🍽'],
                'snack' => ['Snack', '🥪'],
            ];
        @endphp

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 gap-3 lg:gap-2">
            @foreach ($days as $day)
                    <div class="min-w-0">
                        <div class="sticky top-0 text-center rounded-xl border border-zinc-800 bg-zinc-900 py-2 mb-2 {{ $day->isToday() ? 'border-emerald-500/40' : '' }}">
                            <div class="text-xs text-zinc-500 uppercase tracking-wide">{{ $day->format('D') }}</div>
                            <div class="text-lg font-bold text-white {{ $day->isToday() ? 'text-emerald-400' : '' }}">{{ $day->format('j') }}</div>
                        </div>

                        <div class="space-y-2">
                            @foreach ($mealTypes as $type => [$label, $icon])
                                @php $plan = $bySlot[$day->format('Y-m-d').'|'.$type] ?? null; @endphp
                                <div @if ($type === 'snack') x-show="showSnacks" x-cloak @endif
                                     class="bg-zinc-900 rounded-xl border border-zinc-800 p-2 min-h-[88px] flex flex-col">
                                    <div class="flex items-center justify-between mb-1">
                                        <span class="text-[10px] uppercase tracking-wide text-zinc-500">{{ $label }}</span>
                                        @if ($plan)
                                            <div class="flex items-center gap-1">
                                                <button type="button"
                                                    @click="$store.confirm.ask({
                                                        title: 'Cook {{ addslashes($plan->recipe->name) }}?',
                                                        message: 'Log this meal as cooked and deduct available ingredients from inventory?',
                                                        confirmLabel: 'Cook now',
                                                        tone: 'primary',
                                                    }).then(ok => ok && document.getElementById('cook-plan-{{ $plan->id }}').submit())"
                                                    class="text-[10px] px-1.5 py-0.5 rounded bg-emerald-500/15 text-emerald-300 hover:bg-emerald-500/25 transition" title="Cook now">
                                                    Cook
                                                </button>
                                                <button type="button" @click="openPicker('{{ $day->format('Y-m-d') }}', '{{ $type }}')"
                                                    class="text-zinc-500 hover:text-emerald-400" title="Change">
                                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" /></svg>
                                                </button>
                                                <button type="button" @click="document.getElementById('remove-plan-{{ $plan->id }}').submit()"
                                                    class="text-zinc-500 hover:text-red-400" title="Remove">
                                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                                                </button>
                                            </div>
                                        @endif
                                    </div>

                                    @if ($plan)
                                        @php
                                            $a = $availability[$plan->recipe_id] ?? ['available_count' => 0, 'total' => 0, 'ready' => false];
                                        @endphp
                                        <a href="{{ route('recipes.show', $plan->recipe) }}" class="block group">
                                            <div class="text-sm font-medium text-white leading-snug group-hover:text-emerald-300 line-clamp-2">{{ $plan->recipe->name }}</div>
                                            @if ($plan->recipe->source_name)
                                                <div class="text-[11px] text-zinc-400 truncate">{{ $plan->recipe->source_name }}</div>
                                            @endif
                                        </a>
                                        <div class="mt-auto pt-1 flex items-center justify-between">
                                            <span class="text-[10px] text-zinc-500">
                                                @if ($a['total'] > 0)
                                                    {{ $a['available_count'] }}/{{ $a['total'] }}
                                                @endif
                                            </span>
                                            <span class="h-2 w-2 rounded-full {{ $a['total'] === 0 ? 'bg-zinc-700' : ($a['ready'] ? 'bg-emerald-400' : ($a['available_count'] > 0 ? 'bg-amber-400' : 'bg-red-400')) }}"></span>
                                        </div>
                                    @else
                                        <button type="button" @click="openPicker('{{ $day->format('Y-m-d') }}', '{{ $type }}')"
                                            class="flex-1 flex flex-col items-center justify-center gap-0.5 rounded-lg border border-dashed border-zinc-700 hover:border-emerald-500/50 hover:bg-zinc-800/50 transition text-zinc-500 hover:text-emerald-400 py-3">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                                            <span class="text-[10px]">Add Meal</span>
                                        </button>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
        </div>

        @if ($plans->isNotEmpty())
            <div class="bg-zinc-900 rounded-xl border border-zinc-800 p-4">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-sm font-semibold text-white">Missing for This Week's Meals</h3>
                    @if (! empty($weeklyMissing))
                        <span class="text-xs text-zinc-500">{{ count($weeklyMissing) }} {{ Str::plural('ingredient', count($weeklyMissing)) }}</span>
                    @endif
                </div>

                @if (empty($weeklyMissing))
                    <p class="text-sm text-emerald-400">You have all ingredients on hand for this week's planned meals.</p>
                @else
                    <ul class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                        @foreach ($weeklyMissing as $item)
                            @php
                                $badge = match ($item['status']) {
                                    'missing' => ['bg-red-500/10 text-red-300 border-red-500/30', 'Missing'],
                                    'insufficient' => ['bg-amber-500/10 text-amber-300 border-amber-500/30', 'Short'],
                                    default => ['bg-sky-500/10 text-sky-300 border-sky-500/30', 'Review'],
                                };
                            @endphp
                            <li class="flex items-center justify-between gap-2 rounded-lg border border-zinc-800 bg-zinc-800/40 px-3 py-2 text-sm">
                                <div class="min-w-0">
                                    <div class="font-medium text-white truncate">{{ $item['name'] }}</div>
                                    <div class="text-xs text-zinc-400">
                                        @if ($item['status'] === 'manual')
                                            Need {{ $item['required'] }} {{ $item['unit'] }}
                                        @elseif ($item['status'] === 'insufficient')
                                            Short {{ $item['missing'] }} {{ $item['unit'] }} (have {{ $item['available'] }} / {{ $item['required'] }})
                                        @else
                                            Need {{ $item['missing'] }} {{ $item['unit'] }}
                                        @endif
                                    </div>
                                </div>
                                <span class="text-xs px-2 py-0.5 rounded-full border shrink-0 {{ $badge[0] }}">{{ $badge[1] }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif

        {{-- Remove & cook forms rendered per planned meal (kept above the modal) --}}
        <div class="hidden">
            @foreach ($plans as $p)
                <form id="remove-plan-{{ $p->id }}" method="POST" action="{{ route('meal-plan.destroy', $p) }}">
                    @csrf
                    @method('DELETE')
                </form>
                <form id="cook-plan-{{ $p->id }}" method="POST" action="{{ route('recipes.cook', $p->recipe) }}">
                    @csrf
                    <input type="hidden" name="deduct" value="1">
                    <input type="hidden" name="redirect_back" value="1">
                </form>
            @endforeach
        </div>

        {{-- Recipe picker modal --}}
        <div x-show="picker.open" x-cloak class="fixed inset-0 z-50 overflow-y-auto" x-transition.opacity>
            <div class="fixed inset-0 bg-black/60" @click="picker.open = false"></div>
            <div class="relative min-h-full flex items-center justify-center p-4">
                <div class="relative bg-zinc-900 border border-zinc-800 rounded-xl w-full max-w-lg shadow-xl">
                    <div class="flex items-center justify-between p-4 border-b border-zinc-800">
                        <div>
                            <h3 class="font-semibold text-white">Choose a Meal</h3>
                            <p class="text-sm text-zinc-400">
                                <span x-text="picker.date"></span>
                                <span x-show="picker.type" class="capitalize"> · <span x-text="picker.type"></span></span>
                            </p>
                        </div>
                        <button type="button" @click="picker.open = false" class="text-zinc-400 hover:text-white text-2xl leading-none">&times;</button>
                    </div>

                    @if ($recipes->isNotEmpty())
                        <div class="px-4 pt-3">
                            <input type="search" x-ref="pickerSearch" x-model="picker.query" placeholder="Search recipes…"
                                   class="w-full rounded-lg border border-zinc-700 bg-zinc-800 px-3 py-2 text-sm text-zinc-100 placeholder-zinc-500 focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                    @endif

                    <div class="p-4 max-h-[60vh] overflow-y-auto space-y-2">
                        @forelse ($recipes as $recipe)
                            @php
                                $a = $availability[$recipe->id] ?? ['available_count' => 0, 'total' => 0, 'ready' => false];
                                $searchHaystack = strtolower($recipe->name.' '.($recipe->source_name ?? '').' '.implode(' ', $recipe->tags ?? []));
                            @endphp
                            <form method="POST" action="{{ route('meal-plan.store') }}"
                                  x-show="!picker.query.trim() || {{ Js::from($searchHaystack) }}.includes(picker.query.trim().toLowerCase())"
                                  class="flex items-center gap-3 p-2 rounded-lg hover:bg-zinc-800/40 transition">
                                @csrf
                                <input type="hidden" name="recipe_id" value="{{ $recipe->id }}">
                                <input type="hidden" name="meal_date" :value="picker.date">
                                <input type="hidden" name="meal_type" :value="picker.type">
                                <div class="flex-1 min-w-0">
                                    <div class="text-sm font-medium text-white truncate">{{ $recipe->name }}</div>
                                    @if ($recipe->source_name)
                                        <div class="text-xs text-emerald-400/90 truncate">{{ $recipe->source_name }}</div>
                                    @endif
                                    <div class="text-xs text-zinc-500">
                                        @if ($a['total'] > 0)
                                            {{ $a['available_count'] }}/{{ $a['total'] }} ingredients
                                        @else
                                            No ingredients listed
                                        @endif
                                    </div>
                                </div>
                                <span class="h-2.5 w-2.5 rounded-full shrink-0 {{ $a['total'] === 0 ? 'bg-zinc-700' : ($a['ready'] ? 'bg-emerald-400' : ($a['available_count'] > 0 ? 'bg-amber-400' : 'bg-red-400')) }}"></span>
                                <button type="submit" class="shrink-0 text-xs px-3 py-1.5 rounded-md bg-emerald-600 text-white hover:bg-emerald-500">Add</button>
                            </form>
                        @empty
                            <p class="text-sm text-zinc-400 text-center py-4">
                                No recipes yet.
                                <a href="{{ route('recipes.create') }}" class="text-emerald-400 hover:text-emerald-300 ml-1">Create one</a>
                            </p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
