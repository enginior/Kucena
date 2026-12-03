<x-app-layout>
    <x-slot name="title">{{ __('Settings') }}</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-white leading-tight">
                {{ __('Settings') }}
            </h2>
            <a href="{{ route('about') }}">
                <x-secondary-button type="button">{{ __('About & Guide') }}</x-secondary-button>
            </a>
        </div>
    </x-slot>

    @if (session('status'))
        <div class="mb-4 p-3 rounded-lg bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm">
            {{ session('status') }}
        </div>
    @endif

    <div class="space-y-6">
        <!-- Categories -->
        <div class="bg-zinc-900 rounded-xl border border-zinc-800 p-6">
            <h3 class="text-lg font-semibold text-white mb-1">Categories</h3>
            <p class="text-sm text-zinc-400 mb-4">Create custom categories or manage existing ones for your ingredients and products.</p>

            <form method="POST" action="{{ route('settings.categories.store') }}" class="flex flex-col sm:flex-row gap-3 max-w-2xl mb-6">
                @csrf
                <x-text-input name="name" type="text" class="w-full" placeholder="New category name" required />
                <select name="parent_id" aria-label="Parent category" class="w-full sm:w-56 rounded-md border-zinc-700 bg-zinc-800 text-zinc-100 text-sm">
                    <option value="">— Top-level category —</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
                <x-primary-button class="shrink-0">{{ __('Add') }}</x-primary-button>
            </form>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach ($categories as $category)
                    <div class="bg-zinc-800/60 rounded-lg border border-zinc-700 p-3 flex items-center gap-3"
                         x-data="{ editing: false }">
                        <div class="flex-1 min-w-0">
                            <span class="block font-medium text-white truncate">{{ $category->name }}</span>
                            <span class="text-xs text-zinc-500">
                                @if ($category->parent)
                                    in {{ $category->parent->name }} ·
                                @endif
                                {{ $category->ingredients_count + $category->products_count }} items
                            </span>
                        </div>
                        <div class="flex items-center gap-1 shrink-0">
                            <button type="button" @click="editing = !editing"
                                class="p-1.5 rounded-md text-zinc-400 hover:text-zinc-100 hover:bg-zinc-700 transition" title="Rename">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" /></svg>
                            </button>
                            <form method="POST" action="{{ route('settings.categories.destroy', $category) }}"
                                  @submit.prevent="$store.confirm.ask({
                                      title: 'Delete this category?',
                                      message: 'Linked items will keep their data but lose the category.',
                                      confirmLabel: 'Delete',
                                  }).then(ok => ok && $el.submit())">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-1.5 rounded-md text-zinc-400 hover:text-red-400 hover:bg-red-500/10 transition" title="Delete">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" /></svg>
                                </button>
                            </form>
                        </div>

                        <!-- Inline edit modal -->
                        <div x-show="editing" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
                            <div class="fixed inset-0 bg-black/70" @click="editing = false"></div>
                            <form method="POST" action="{{ route('settings.categories.update', $category) }}"
                                  class="relative bg-zinc-900 border border-zinc-800 rounded-xl shadow-2xl p-6 w-full max-w-sm space-y-4">
                                @csrf
                                @method('PUT')
                                <h4 class="text-lg font-semibold text-white">Edit Category</h4>
                                <div>
                                    <x-input-label :value="__('Name')" />
                                    <x-text-input name="name" type="text" class="mt-1 w-full" value="{{ $category->name }}" required />
                                </div>
                                <div>
                                    <x-input-label :value="__('Parent Category')" />
                                    <select name="parent_id" class="mt-1 w-full rounded-md border-zinc-700 bg-zinc-800 text-zinc-100 text-sm">
                                        <option value="">— Top-level category —</option>
                                        @foreach ($categories as $parentOption)
                                            @continue($parentOption->id === $category->id)
                                            <option value="{{ $parentOption->id }}" @selected($category->parent_id === $parentOption->id)>{{ $parentOption->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="flex justify-end gap-3 pt-2">
                                    <x-secondary-button type="button" @click="editing = false">{{ __('Cancel') }}</x-secondary-button>
                                    <x-primary-button>{{ __('Save') }}</x-primary-button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
