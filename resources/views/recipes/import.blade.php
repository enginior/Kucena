<x-app-layout>
    <x-slot name="title">{{ __('Import Recipe') }}</x-slot>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">
            {{ __('Import Recipe from URL') }}
        </h2>
    </x-slot>

    <div
        x-data="{
            tab: @js(($errors->has('html') || $errors->has('source_url') || old('mode') === 'html') ? 'html' : 'url'),
            sourceUrl: @js((string) old('source_url', old('url', ''))),
            switchToHtml() {
                if (!this.sourceUrl) {
                    const urlInput = document.getElementById('url');
                    if (urlInput && urlInput.value) {
                        this.sourceUrl = urlInput.value;
                    }
                }
                this.tab = 'html';
            },
        }"
        class="max-w-2xl space-y-6"
    >
        <div class="bg-zinc-900 rounded-xl border border-zinc-800 p-6">
            <div class="mb-5 flex items-center gap-2 border-b border-zinc-800 pb-4">
                <button type="button" @click="tab = 'url'"
                        :class="tab === 'url' ? 'bg-emerald-500/15 border-emerald-500/40 text-emerald-300' : 'bg-zinc-800/60 border-zinc-700 text-zinc-400 hover:text-zinc-200'"
                        class="rounded-lg border px-3 py-1.5 text-sm font-medium transition">
                    {{ __('From URL') }}
                </button>
                <button type="button" @click="switchToHtml()"
                        :class="tab === 'html' ? 'bg-emerald-500/15 border-emerald-500/40 text-emerald-300' : 'bg-zinc-800/60 border-zinc-700 text-zinc-400 hover:text-zinc-200'"
                        class="rounded-lg border px-3 py-1.5 text-sm font-medium transition">
                    {{ __('Paste Page HTML') }}
                </button>
            </div>

            <form x-show="tab === 'url'" method="POST" action="{{ route('recipes.import.preview') }}" class="space-y-4">
                @csrf

                <div>
                    <x-input-label for="url" :value="__('Recipe URL')" />
                    <x-text-input id="url" name="url" type="url" class="mt-1 block w-full"
                                  placeholder="https://example.com/chicken-adobo"
                                  value="{{ old('url') }}" required autofocus />
                    <x-input-error class="mt-2" :messages="$errors->get('url')" />
                    @if (str_contains((string) $errors->first('url'), 'Paste Page HTML'))
                        <p class="mt-2 text-xs">
                            <button type="button" @click="switchToHtml()"
                                    class="font-medium text-emerald-400 hover:text-emerald-300 underline">
                                Switch to Paste Page HTML with this URL →
                            </button>
                        </p>
                    @endif
                    <p class="mt-2 text-xs text-zinc-500">
                        Paste a link to a recipe page. KuCena reads the page's structured recipe data
                        (ingredients, steps, servings) and shows it for review before saving anything.
                    </p>
                </div>

                <div class="rounded-lg border border-amber-500/20 bg-amber-500/5 p-3 text-xs text-amber-200/90">
                    Only public recipe pages can be imported. Pages behind a login or on a private
                    network are blocked.
                </div>

                <div class="flex items-center justify-end gap-3">
                    <a href="{{ route('recipes.index') }}">
                        <x-secondary-button type="button">{{ __('Cancel') }}</x-secondary-button>
                    </a>
                    <x-primary-button>{{ __('Fetch Recipe') }}</x-primary-button>
                </div>
            </form>

            <form x-show="tab === 'html'" x-cloak method="POST" action="{{ route('recipes.import.preview') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="mode" value="html">

                <div>
                    <x-input-label for="source_url" :value="__('Source URL (optional)')" />
                    <x-text-input id="source_url" name="source_url" type="url" x-model="sourceUrl"
                                  class="mt-1 block w-full"
                                  placeholder="https://www.knorr.com/ph/r/..."
                                  value="{{ old('source_url', old('url')) }}" />
                    <x-input-error class="mt-2" :messages="$errors->get('source_url')" />
                    <p class="mt-1 text-xs text-zinc-500">
                        Optional — used for the "Original recipe" link and source label if the page HTML doesn't include a canonical link.
                    </p>
                </div>

                <div>
                    <x-input-label for="html" :value="__('Page HTML')" />
                    <textarea id="html" name="html" rows="10" required
                              placeholder="Paste the full page source HTML here..."
                              class="mt-1 block w-full rounded-md border-zinc-700 bg-zinc-800 text-zinc-100 placeholder-zinc-500 font-mono text-xs">{{ old('html') }}</textarea>
                    <x-input-error class="mt-2" :messages="$errors->get('html')" />
                </div>

                <div class="rounded-lg border border-zinc-700/70 bg-zinc-800/50 p-3 text-xs text-zinc-300 space-y-1">
                    <p class="font-medium text-zinc-200">How to import from a site that returns HTTP 403:</p>
                    <p class="text-zinc-400">
                        1. Open the recipe page in your browser ·
                        2. Press <kbd class="px-1 py-0.5 rounded bg-zinc-700 text-zinc-200">Ctrl+U</kbd> (View Page Source), then <kbd class="px-1 py-0.5 rounded bg-zinc-700 text-zinc-200">Ctrl+A</kbd> and <kbd class="px-1 py-0.5 rounded bg-zinc-700 text-zinc-200">Ctrl+C</kbd> ·
                        3. Paste it above and click <span class="text-emerald-400 font-medium">Parse HTML</span>.
                    </p>
                </div>

                <div class="flex items-center justify-end gap-3">
                    <a href="{{ route('recipes.index') }}">
                        <x-secondary-button type="button">{{ __('Cancel') }}</x-secondary-button>
                    </a>
                    <x-primary-button>{{ __('Parse HTML') }}</x-primary-button>
                </div>
            </form>
        </div>

        <div class="text-sm text-zinc-500">
            <p class="font-medium text-zinc-400">Prefer to type it yourself?</p>
            <p>
                <a href="{{ route('recipes.create') }}" class="text-emerald-400 hover:text-emerald-300">Create a recipe manually</a>
                instead — importing is entirely optional.
            </p>
        </div>
    </div>
</x-app-layout>
