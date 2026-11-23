<x-app-layout>
    <x-slot name="title">{{ __('New Recipe') }}</x-slot>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">
            {{ __('New Recipe') }}
        </h2>
    </x-slot>

    <div class="bg-zinc-900 rounded-xl border border-zinc-800 p-6 max-w-3xl">
        <form method="POST" action="{{ route('recipes.store') }}" enctype="multipart/form-data">
            @csrf
            @include('recipes._form', ['recipe' => null, 'ingredients' => collect()])

            <div class="mt-6 flex justify-end gap-3">
                <a href="{{ route('recipes.index') }}">
                    <x-secondary-button type="button">{{ __('Cancel') }}</x-secondary-button>
                </a>
                <x-primary-button>{{ __('Create Recipe') }}</x-primary-button>
            </div>
        </form>
    </div>
</x-app-layout>
