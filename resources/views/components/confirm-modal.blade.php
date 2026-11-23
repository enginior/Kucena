{{--
    Single confirmation dialog for the whole app. It reads its copy and tone
    from the Alpine `confirm` store, so any form can prompt before submitting.
--}}
<div
    x-data
    x-cloak
    x-show="$store.confirm.open"
    x-effect="if ($store.confirm.open) $nextTick(() => {
        ($store.confirm.tone === 'danger' ? $refs.cancelButton : $refs.confirmButton)?.focus()
    })"
    x-on:keydown.escape.window="$store.confirm.cancel()"
    class="fixed inset-0 z-[100] flex items-end justify-center p-4 sm:items-center sm:p-6"
    role="dialog"
    aria-modal="true"
    :aria-label="$store.confirm.title"
>
    <div
        class="absolute inset-0 bg-black/70 backdrop-blur-sm"
        x-show="$store.confirm.open"
        x-transition.opacity.duration.150ms
        @click="$store.confirm.cancel()"
    ></div>

    <div
        class="relative w-full max-w-md overflow-hidden rounded-2xl border border-zinc-800 bg-zinc-900 shadow-2xl"
        x-show="$store.confirm.open"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 translate-y-3 sm:translate-y-0 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave-end="opacity-0 translate-y-2 sm:translate-y-0 sm:scale-95"
    >
        <div class="flex gap-4 p-5 sm:p-6">
            <div
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full"
                :class="$store.confirm.tone === 'danger'
                    ? 'bg-red-500/10 text-red-400'
                    : 'bg-emerald-500/10 text-emerald-400'"
            >
                <svg
                    class="h-5 w-5"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.5"
                    viewBox="0 0 24 24"
                    x-show="$store.confirm.tone === 'danger'"
                >
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                </svg>
                <svg
                    class="h-5 w-5"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.5"
                    viewBox="0 0 24 24"
                    x-show="$store.confirm.tone !== 'danger'"
                >
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>

            <div class="min-w-0">
                <h3 class="text-base font-semibold text-white" x-text="$store.confirm.title"></h3>
                <p class="mt-1 text-sm leading-relaxed text-zinc-400" x-text="$store.confirm.message"></p>
            </div>
        </div>

        <div class="flex flex-col-reverse gap-2 border-t border-zinc-800 bg-zinc-900/60 px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
            <button
                type="button"
                x-ref="cancelButton"
                @click="$store.confirm.cancel()"
                class="inline-flex items-center justify-center rounded-lg border border-zinc-700 bg-zinc-800 px-4 py-2 text-sm font-medium text-zinc-200 transition hover:bg-zinc-700 focus:outline-none focus:ring-2 focus:ring-zinc-500 focus:ring-offset-2 focus:ring-offset-zinc-900"
            >
                <span x-text="$store.confirm.cancelLabel"></span>
            </button>
            <button
                type="button"
                x-ref="confirmButton"
                @click="$store.confirm.agree()"
                class="inline-flex items-center justify-center rounded-lg px-4 py-2 text-sm font-semibold text-white shadow-sm transition focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-zinc-900"
                :class="$store.confirm.tone === 'danger'
                    ? 'bg-red-600 hover:bg-red-500 focus:ring-red-500'
                    : 'bg-emerald-600 hover:bg-emerald-500 focus:ring-emerald-500'"
            >
                <span x-text="$store.confirm.confirmLabel"></span>
            </button>
        </div>
    </div>
</div>
