@props([
    'align' => 'right',
    'width' => 'w-44',
    'title' => null,
])

<div
    x-data="{
        open: false,
        id: 'dd-' + Math.random().toString(36).slice(2, 9),
        toggle() {
            if (this.open) {
                this.open = false;
                return;
            }
            window.dispatchEvent(new CustomEvent('kk-close-popups', { detail: this.id }));
            this.open = true;
        }
    }"
    x-on:kk-close-popups.window="if ($event.detail !== id) open = false"
    @keydown.escape.window="if (open) open = false"
    class="relative inline-block"
>
    <div @click="toggle()" class="inline-flex">
        {{ $trigger }}
    </div>

    <div
        x-show="open"
        x-cloak
        class="fixed inset-0 z-[92] flex items-center justify-center p-3 sm:p-4"
        role="dialog"
        aria-modal="true"
        aria-label="{{ $title ?? __('kaskelas.actions.detail') }}"
    >
        <div
            x-show="open"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-120"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="open = false"
            class="kk-modal-backdrop fixed inset-0"
            style="background-color: var(--kk-backdrop);"
        ></div>

        <div
            x-show="open"
            x-transition:enter="transition ease-out duration-170"
            x-transition:enter-start="opacity-0 scale-95 translate-y-1.5"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="transition ease-in duration-120"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 translate-y-1.5"
            @click="open = false"
            role="menu"
            class="relative z-10 w-full max-w-[300px] sm:max-w-[320px] max-h-[75dvh] overflow-y-auto kk-scroll-thin rounded-2xl border border-kk-border bg-kk-card p-2 text-kk-text kk-elevated-shadow space-y-1"
        >
            {{ $slot }}
        </div>
    </div>
</div>
