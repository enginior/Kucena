<x-app-layout>
    <x-slot name="title">{{ __('Import Recipe') }}</x-slot>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">
            {{ __('Import Recipe from URL') }}
        </h2>
    </x-slot>

    <div class="max-w-2xl space-y-6">
        <div class="bg-zinc-900 rounded-xl border border-zinc-800 p-6">
            <form method="POST" action="{{ route('recipes.import.preview') }}" class="space-y-4">
                @csrf

                <div>
                    <x-input-label for="url" :value="__('Recipe URL')" />
                    <x-text-input id="url" name="url" type="url" class="mt-1 block w-full"
                                  placeholder="https://example.com/chicken-adobo"
                                  value="{{ old('url') }}" required autofocus />
                    <x-input-error class="mt-2" :messages="$errors->get('url')" />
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
