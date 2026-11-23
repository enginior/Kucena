<x-app-layout>
    <x-slot name="title">{{ __('Edit Recipe') }}</x-slot>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">
            {{ __('Edit Recipe') }}
        </h2>
    </x-slot>

    <div class="bg-zinc-900 rounded-xl border border-zinc-800 p-6 max-w-3xl">
        <form method="POST" action="{{ route('recipes.update', $recipe) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('recipes._form', ['recipe' => $recipe, 'ingredients' => $recipe->recipeIngredients])
            <x-input-error class="mt-2" :messages="$errors->get('ingredients')" />

            <div class="mt-6 flex justify-end gap-3">
                <a href="{{ route('recipes.show', $recipe) }}">
                    <x-secondary-button type="button">{{ __('Cancel') }}</x-secondary-button>
                </a>
                <x-primary-button>{{ __('Save Changes') }}</x-primary-button>
            </div>
        </form>
    </div>
</x-app-layout>
