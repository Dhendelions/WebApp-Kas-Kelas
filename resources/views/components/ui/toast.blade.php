<div
    x-data="{
        toasts: [],
        add(detail) {
            const id = Date.now() + Math.random();
            const variant = detail?.variant ?? 'info';
            const title = detail?.title ?? '';
            const message = detail?.message ?? '';
            this.toasts.push({ id, variant, title, message });
            setTimeout(() => this.remove(id), detail?.duration ?? 4000);
        },
        remove(id) {
            this.toasts = this.toasts.filter(t => t.id !== id);
        }
    }"
    x-on:toast.window="add($event.detail)"
    aria-live="polite"
    aria-atomic="true"
    class="pointer-events-none fixed inset-x-0 top-3 z-50 mx-auto flex w-full max-w-md flex-col gap-2 px-3 sm:px-4"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-y-2 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-2"
            role="status"
            class="pointer-events-auto flex items-start gap-3 rounded-2xl border bg-kk-elevated p-3.5 text-sm text-kk-text kk-elevated-shadow"
            :class="{
                'border-kk-income/45': toast.variant === 'success',
                'border-kk-expense/45': toast.variant === 'error',
                'border-kk-warning/45': toast.variant === 'warning',
                'border-kk-info/45': toast.variant === 'info',
            }"
        >
            <span
                class="mt-0.5 h-2.5 w-2.5 shrink-0 rounded-full"
                :class="{
                    'bg-kk-income': toast.variant === 'success',
                    'bg-kk-expense': toast.variant === 'error',
                    'bg-kk-warning': toast.variant === 'warning',
                    'bg-kk-info': toast.variant === 'info',
                }"
                aria-hidden="true"
            ></span>

            <div class="min-w-0 flex-1">
                <p x-show="toast.title" x-text="toast.title" class="text-xs font-bold text-kk-text"></p>
                <p x-show="toast.message" x-text="toast.message" class="text-xs text-kk-text-secondary leading-relaxed"></p>
            </div>

            <button
                type="button"
                @click="remove(toast.id)"
                class="shrink-0 rounded-lg p-1 text-kk-text-muted hover:bg-kk-card hover:text-kk-text"
                aria-label="{{ __('kaskelas.actions.close') }}"
            >
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                    <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                </svg>
            </button>
        </div>
    </template>
</div>
