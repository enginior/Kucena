<x-app-layout>
    <x-slot name="title">{{ __('About & Guide') }}</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-white leading-tight">
                {{ __('About & Guide') }}
            </h2>
            <a href="{{ route('meal-plan.index') }}">
                <x-secondary-button type="button">{{ __('Back to Meal Plan') }}</x-secondary-button>
            </a>
        </div>
    </x-slot>

    <div class="max-w-4xl space-y-6">
        <!-- About KuCena -->
        <section class="bg-zinc-900 rounded-xl border border-zinc-800 p-6">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <h3 class="text-lg font-semibold text-white">About KuCena</h3>
                <span class="text-xs px-2.5 py-1 rounded-full bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">
                    Inventory → Recipes → Meal Plan
                </span>
            </div>

            <p class="text-sm text-zinc-300 leading-relaxed">
                KuCena is a lightweight, self-hosted household kitchen manager built for everyday Filipino home cooking.
                It stays intentionally simple—focused on what you have on hand and what you want to cook next, without
                heavy cost accounting, supplier tracking, or external telemetry.
            </p>

            <div class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="rounded-lg border border-zinc-800 bg-zinc-800/40 p-3">
                    <div class="text-xs font-semibold uppercase tracking-wide text-emerald-400">1. Stock</div>
                    <p class="mt-1 text-sm text-zinc-300">What ingredients do I currently have?</p>
                </div>
                <div class="rounded-lg border border-zinc-800 bg-zinc-800/40 p-3">
                    <div class="text-xs font-semibold uppercase tracking-wide text-emerald-400">2. Cook</div>
                    <p class="mt-1 text-sm text-zinc-300">What can I cook with them right now?</p>
                </div>
                <div class="rounded-lg border border-zinc-800 bg-zinc-800/40 p-3">
                    <div class="text-xs font-semibold uppercase tracking-wide text-emerald-400">3. Plan</div>
                    <p class="mt-1 text-sm text-zinc-300">What meals am I planning to cook this week?</p>
                </div>
            </div>
        </section>

        <!-- Mini Tutorial / How-To Guide -->
        <section class="bg-zinc-900 rounded-xl border border-zinc-800 p-6 space-y-4">
            <div>
                <h3 class="text-lg font-semibold text-white">How to Use KuCena</h3>
                <p class="mt-1 text-sm text-zinc-400">Follow these five quick steps to manage your kitchen from stock to table.</p>
            </div>

            <div class="space-y-3" x-data="{ openStep: 1 }">
                <!-- Step 1 -->
                <div class="rounded-xl border border-zinc-800 bg-zinc-800/30 overflow-hidden">
                    <button type="button" @click="openStep = openStep === 1 ? null : 1"
                            class="w-full flex items-center justify-between gap-3 p-4 text-left hover:bg-zinc-800/50 transition">
                        <div class="flex items-center gap-3">
                            <span class="h-7 w-7 rounded-full bg-emerald-500/15 text-emerald-300 text-xs font-semibold flex items-center justify-center shrink-0">1</span>
                            <span class="font-medium text-white">Track Your Kitchen Inventory</span>
                        </div>
                        <span class="text-xs text-zinc-400" x-text="openStep === 1 ? 'Hide' : 'Show'"></span>
                    </button>
                    <div x-show="openStep === 1" class="px-4 pb-4 pt-1 text-sm text-zinc-300 space-y-2 border-t border-zinc-800/80">
                        <p>
                            Open <a href="{{ route('inventory.index') }}" class="text-emerald-400 hover:text-emerald-300 font-medium">Inventory</a>
                            and click <strong>Add Item</strong> to log what is in your kitchen:
                        </p>
                        <ul class="list-disc list-inside space-y-1 text-zinc-400">
                            <li><strong>Fresh / Ingredient</strong> for produce, meats, and staples (e.g., Tomato, Garlic, Chicken).</li>
                            <li><strong>Packaged / Product</strong> for branded items (e.g., <em>Silver Swan Soy Sauce</em>). Link products to a generic ingredient (<em>Soy Sauce</em>) so any brand counts toward your recipes.</li>
                            <li>Use <strong>+ Create new ingredient / product</strong> inside the modal to define a new item and add stock in one step.</li>
                            <li>Set an optional <strong>Storage Location</strong> (<em>Pantry</em>, <em>Fridge</em>, <em>Freezer</em>) and <strong>Expiration Date</strong>, then use the inline <strong>−</strong> / <strong>+</strong> buttons or Stock/Location/Category filters anytime.</li>
                        </ul>
                    </div>
                </div>

                <!-- Step 2 -->
                <div class="rounded-xl border border-zinc-800 bg-zinc-800/30 overflow-hidden">
                    <button type="button" @click="openStep = openStep === 2 ? null : 2"
                            class="w-full flex items-center justify-between gap-3 p-4 text-left hover:bg-zinc-800/50 transition">
                        <div class="flex items-center gap-3">
                            <span class="h-7 w-7 rounded-full bg-emerald-500/15 text-emerald-300 text-xs font-semibold flex items-center justify-center shrink-0">2</span>
                            <span class="font-medium text-white">Add or Import Recipes</span>
                        </div>
                        <span class="text-xs text-zinc-400" x-text="openStep === 2 ? 'Hide' : 'Show'"></span>
                    </button>
                    <div x-show="openStep === 2" x-cloak class="px-4 pb-4 pt-1 text-sm text-zinc-300 space-y-2 border-t border-zinc-800/80">
                        <p>
                            Build your cookbook from <a href="{{ route('recipes.create') }}" class="text-emerald-400 hover:text-emerald-300 font-medium">New Recipe</a>
                            or pull one from a webpage using <a href="{{ route('recipes.import.create') }}" class="text-emerald-400 hover:text-emerald-300 font-medium">Import from URL</a>:
                        </p>
                        <ul class="list-disc list-inside space-y-1 text-zinc-400">
                            <li>Reference generic ingredient names (like <em>Soy Sauce</em> or <em>Garlic</em>); autocomplete suggestions help avoid duplicates, and matching is case-insensitive.</li>
                            <li>Add quantities, units, optional prep notes (like <em>minced</em>), servings, comma-separated tags, and one instruction step per line.</li>
                            <li>Use optional <strong>Source / Version</strong> labels (e.g., <em>Panlasang Pinoy</em>, <em>Knorr PH</em>, <em>Mom's Version</em>) and <strong>Source URL</strong> links to tell apart multiple versions of the same dish across Recipes, the Meal Plan picker, and Recently Cooked.</li>
                            <li>Imported recipes open a preview screen first (warning if a same-named recipe already exists) so you can review ingredients and steps before saving. If a site blocks direct requests (<code>HTTP 403</code>), switch to the <strong>Paste Page HTML</strong> tab (<kbd class="px-1 py-0.5 rounded bg-zinc-700 text-zinc-200">Ctrl+U</kbd> → <kbd class="px-1 py-0.5 rounded bg-zinc-700 text-zinc-200">Ctrl+A</kbd> → <kbd class="px-1 py-0.5 rounded bg-zinc-700 text-zinc-200">Ctrl+C</kbd>) to parse the page source directly.</li>
                        </ul>
                    </div>
                </div>

                <!-- Step 3 -->
                <div class="rounded-xl border border-zinc-800 bg-zinc-800/30 overflow-hidden">
                    <button type="button" @click="openStep = openStep === 3 ? null : 3"
                            class="w-full flex items-center justify-between gap-3 p-4 text-left hover:bg-zinc-800/50 transition">
                        <div class="flex items-center gap-3">
                            <span class="h-7 w-7 rounded-full bg-emerald-500/15 text-emerald-300 text-xs font-semibold flex items-center justify-center shrink-0">3</span>
                            <span class="font-medium text-white">Check Availability, Scale &amp; Cook</span>
                        </div>
                        <span class="text-xs text-zinc-400" x-text="openStep === 3 ? 'Hide' : 'Show'"></span>
                    </button>
                    <div x-show="openStep === 3" x-cloak class="px-4 pb-4 pt-1 text-sm text-zinc-300 space-y-2 border-t border-zinc-800/80">
                        <p>
                            See what you can make in <a href="{{ route('recipes.index', ['filter' => 'suggested']) }}" class="text-emerald-400 hover:text-emerald-300 font-medium">Suggested Recipes</a>
                            and track past meals in <a href="{{ route('cooked.index') }}" class="text-emerald-400 hover:text-emerald-300 font-medium">Recently Cooked</a>:
                        </p>
                        <ul class="list-disc list-inside space-y-1 text-zinc-400">
                            <li>Use <strong>Suggested</strong>, <strong>Ready to Cook</strong>, <strong>Almost Ready</strong>, or <strong>Favorites</strong> pills to narrow down recipes. Suggested dishes rank higher when they use ingredients expiring within 7 days.</li>
                            <li>On a recipe page, adjust the <strong>Serves − / +</strong> stepper to scale ingredient quantities live for your household batch.</li>
                            <li>Click <strong>Cook now</strong> to record the meal; keep <strong>Deduct stock</strong> checked to subtract scaled quantities from inventory (soonest-expiring items are consumed first).</li>
                        </ul>
                    </div>
                </div>

                <!-- Step 4 -->
                <div class="rounded-xl border border-zinc-800 bg-zinc-800/30 overflow-hidden">
                    <button type="button" @click="openStep = openStep === 4 ? null : 4"
                            class="w-full flex items-center justify-between gap-3 p-4 text-left hover:bg-zinc-800/50 transition">
                        <div class="flex items-center gap-3">
                            <span class="h-7 w-7 rounded-full bg-emerald-500/15 text-emerald-300 text-xs font-semibold flex items-center justify-center shrink-0">4</span>
                            <span class="font-medium text-white">Plan Your Week</span>
                        </div>
                        <span class="text-xs text-zinc-400" x-text="openStep === 4 ? 'Hide' : 'Show'"></span>
                    </button>
                    <div x-show="openStep === 4" x-cloak class="px-4 pb-4 pt-1 text-sm text-zinc-300 space-y-2 border-t border-zinc-800/80">
                        <p>
                            The <a href="{{ route('meal-plan.index') }}" class="text-emerald-400 hover:text-emerald-300 font-medium">Meal Plan</a>
                            is your home screen:
                        </p>
                        <ul class="list-disc list-inside space-y-1 text-zinc-400">
                            <li>Click <strong>+ Add Meal</strong> on Breakfast, Lunch, or Dinner—or toggle <strong>Snacks / Merienda</strong> for extra daily slots—then search and pick a recipe.</li>
                            <li>Click <strong>Cook</strong> right on a planned meal card to log and deduct it without leaving the calendar.</li>
                            <li>Check <strong>Missing for This Week's Meals</strong> below the calendar to see any short or missing ingredients across the whole week at a glance.</li>
                        </ul>
                    </div>
                </div>

                <!-- Step 5 -->
                <div class="rounded-xl border border-zinc-800 bg-zinc-800/30 overflow-hidden">
                    <button type="button" @click="openStep = openStep === 5 ? null : 5"
                            class="w-full flex items-center justify-between gap-3 p-4 text-left hover:bg-zinc-800/50 transition">
                        <div class="flex items-center gap-3">
                            <span class="h-7 w-7 rounded-full bg-emerald-500/15 text-emerald-300 text-xs font-semibold flex items-center justify-center shrink-0">5</span>
                            <span class="font-medium text-white">Expiring Soon, Stock History &amp; Settings</span>
                        </div>
                        <span class="text-xs text-zinc-400" x-text="openStep === 5 ? 'Hide' : 'Show'"></span>
                    </button>
                    <div x-show="openStep === 5" x-cloak class="px-4 pb-4 pt-1 text-sm text-zinc-300 space-y-2 border-t border-zinc-800/80">
                        <ul class="list-disc list-inside space-y-1 text-zinc-400">
                            <li>Check <a href="{{ route('inventory.expiring') }}" class="text-emerald-400 hover:text-emerald-300 font-medium">Expiring Soon</a> (3, 7, 14, or 30 days) to use older items before they spoil.</li>
                            <li>Review <a href="{{ route('inventory.history') }}" class="text-emerald-400 hover:text-emerald-300 font-medium">Stock History</a> to see added, adjusted, removed, and cooked movements.</li>
                            <li>Manage custom categories and optional subcategories in <a href="{{ route('settings.index') }}" class="text-emerald-400 hover:text-emerald-300 font-medium">Settings</a>.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <!-- Quick Reference -->
        <section class="bg-zinc-900 rounded-xl border border-zinc-800 p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <h3 class="text-base font-semibold text-white mb-2">Unit Conversions</h3>
                <p class="text-sm text-zinc-400 mb-3">
                    KuCena automatically converts compatible units within the same measurement family:
                </p>
                <ul class="space-y-1.5 text-sm text-zinc-300">
                    <li><span class="text-zinc-500">Weight:</span> <code class="text-emerald-300">kg ↔ g ↔ mg ↔ oz ↔ lb</code></li>
                    <li><span class="text-zinc-500">Volume:</span> <code class="text-emerald-300">L ↔ ml ↔ tsp ↔ tbsp ↔ cup</code></li>
                    <li><span class="text-zinc-500">Count:</span> <code class="text-emerald-300">pcs ↔ pc ↔ piece ↔ pieces</code></li>
                </ul>
                <p class="mt-3 text-xs text-zinc-500">
                    Cross-type or ingredient-density conversions (e.g., <em>cloves → g</em> or <em>bottle → ml</em>) are never guessed and are flagged for review.
                </p>
            </div>

            <div>
                <h3 class="text-base font-semibold text-white mb-2">Availability Badges</h3>
                <ul class="space-y-2 text-sm">
                    <li class="flex items-center gap-2.5">
                        <span class="text-xs px-2 py-0.5 rounded-full border bg-emerald-500/10 text-emerald-300 border-emerald-500/30">✓ Available</span>
                        <span class="text-zinc-300">Enough compatible stock on hand.</span>
                    </li>
                    <li class="flex items-center gap-2.5">
                        <span class="text-xs px-2 py-0.5 rounded-full border bg-amber-500/10 text-amber-300 border-amber-500/30">⚠ Insufficient</span>
                        <span class="text-zinc-300">Some stock exists, but less than needed.</span>
                    </li>
                    <li class="flex items-center gap-2.5">
                        <span class="text-xs px-2 py-0.5 rounded-full border bg-red-500/10 text-red-300 border-red-500/30">✗ Missing</span>
                        <span class="text-zinc-300">No matching stock in inventory.</span>
                    </li>
                    <li class="flex items-center gap-2.5">
                        <span class="text-xs px-2 py-0.5 rounded-full border bg-sky-500/10 text-sky-300 border-sky-500/30">? Review</span>
                        <span class="text-zinc-300">Unit differs in kind and needs a quick manual check.</span>
                    </li>
                </ul>
            </div>
        </section>
    </div>
</x-app-layout>
