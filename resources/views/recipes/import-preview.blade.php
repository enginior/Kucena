<x-app-layout>
    <x-slot name="title">{{ __('Review Import') }}</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-white leading-tight">
                {{ __('Review Imported Recipe') }}
            </h2>
            <a href="{{ route('recipes.import.create') }}">
                <x-secondary-button type="button">{{ __('Try Another URL') }}</x-secondary-button>
            </a>
        </div>
    </x-slot>

    <div class="max-w-3xl space-y-6">
        <div class="bg-zinc-900 rounded-xl border border-zinc-800 p-4 text-sm">
            <div class="flex flex-wrap items-center gap-2 text-zinc-400">
                <span class="text-zinc-500">Source:</span>
                @if ($draft['source_url'])
                    <a href="{{ $draft['source_url'] }}" target="_blank" rel="noopener noreferrer"
                       class="text-emerald-400 hover:text-emerald-300 break-all">
                        {{ $draft['source_url'] }}
                    </a>
                @else
                    <span class="text-zinc-500">not recorded</span>
                @endif
            </div>
            <div class="mt-2 flex flex-wrap gap-3 text-xs text-zinc-500">
                <span>{{ count($draft['ingredients']) }} {{ Str::plural('ingredient', count($draft['ingredients'])) }} found</span>
                <span>·</span>
                <span>{{ count($draft['instructions']) }} {{ Str::plural('step', count($draft['instructions'])) }} found</span>
                @if ($draft['servings'])
                    <span>·</span>
                    <span>Serves {{ $draft['servings'] }}</span>
                @endif
            </div>
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-red-500/30 bg-red-500/10 p-4 text-sm text-red-200">
                <p class="font-medium">This recipe has not been saved yet.</p>
                <ul class="mt-2 list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($draft['warning'])
            <div class="rounded-xl border border-amber-500/30 bg-amber-500/10 p-4 text-sm text-amber-200">
                {{ $draft['warning'] }}
            </div>
        @endif

        @if (($existingVersions ?? collect())->isNotEmpty())
            <div class="rounded-xl border border-amber-500/30 bg-amber-500/10 p-4 text-sm text-amber-200">
                <p class="font-medium">You already have {{ $existingVersions->count() }} {{ Str::plural('recipe', $existingVersions->count()) }} named "{{ $recipe->name }}".</p>
                <p class="mt-1 text-amber-200/80">
                    Existing {{ Str::plural('version', $existingVersions->count()) }}:
                    {{ $existingVersions->map(fn ($existing) => $existing->source_name ?: 'no version label')->implode(', ') }}.
                    Set the <span class="font-medium text-amber-100">Source / Version</span> field below so you can tell them apart.
                </p>
            </div>
        @endif

        <form method="POST" action="{{ route('recipes.import.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="remote_image_url" value="{{ $draft['image'] }}">

            @if ($draft['image'])
                <div class="mb-6 rounded-xl border border-zinc-800 bg-zinc-900 p-4">
                    <p class="text-sm font-medium text-zinc-300">Image found on the page</p>
                    <div class="mt-3 flex flex-wrap items-center gap-4">
                        <img src="{{ $draft['image'] }}" alt=""
                             class="h-24 w-24 rounded-lg border border-zinc-700 object-cover bg-zinc-800"
                             referrerpolicy="no-referrer">
                        <label class="inline-flex items-center gap-2 text-sm text-zinc-300">
                            <input type="checkbox" name="use_remote_image" value="1" checked
                                   class="rounded border-zinc-600 bg-zinc-800 text-emerald-500 focus:ring-emerald-500">
                            Save this image with the recipe
                        </label>
                    </div>
                    <p class="mt-2 text-xs text-zinc-500">
                        The image is downloaded, resized, and converted to WebP. Upload your own below to override it.
                    </p>
                </div>
            @endif

            <div class="bg-zinc-900 rounded-xl border border-zinc-800 p-6">
                @include('recipes._form', ['recipe' => $recipe, 'ingredients' => $ingredients])

                <div class="mt-6 flex items-center justify-end gap-3">
                    <a href="{{ route('recipes.import.create') }}">
                        <x-secondary-button type="button">{{ __('Cancel') }}</x-secondary-button>
                    </a>
                    <x-primary-button>{{ __('Save Recipe') }}</x-primary-button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
