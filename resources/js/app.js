import Alpine from 'alpinejs';

window.Alpine = Alpine;

/**
 * Promise-based confirmation dialog. Forms call:
 *
 *   $store.confirm.ask({ title, message, confirmLabel, tone })
 *       .then(ok => ok && $el.submit())
 *
 * The dialog markup lives in resources/views/components/confirm-modal.blade.php
 * and is rendered once by the app layout.
 */
Alpine.store('confirm', {
    open: false,
    title: 'Are you sure?',
    message: '',
    confirmLabel: 'Confirm',
    cancelLabel: 'Cancel',
    tone: 'danger',
    resolver: null,

    ask(options = {}) {
        // Settle any prompt that is still open instead of dropping it.
        this.settle(false);

        this.title = options.title ?? 'Are you sure?';
        this.message = options.message ?? '';
        this.confirmLabel = options.confirmLabel ?? 'Confirm';
        this.cancelLabel = options.cancelLabel ?? 'Cancel';
        this.tone = options.tone === 'primary' ? 'primary' : 'danger';
        this.open = true;

        return new Promise((resolve) => {
            this.resolver = resolve;
        });
    },

    agree() {
        this.settle(true);
    },

    cancel() {
        this.settle(false);
    },

    settle(result) {
        this.open = false;

        if (this.resolver) {
            const resolve = this.resolver;
            this.resolver = null;
            resolve(result);
        }
    },
});

Alpine.start();
