@props([
    'name' => 'modal',
    'title' => null,
    'subtitle' => null,
    'maxWidth' => 'sm',
    'bodyClass' => 'px-4 py-3.5',
])

@php
    $widths = [
        'sm' => 'max-w-[340px] sm:max-w-[380px]',
        'md' => 'max-w-[360px] sm:max-w-[400px]',
        'lg' => 'max-w-[390px] sm:max-w-[440px]',
    ];
    $widthClass = $widths[$maxWidth] ?? $widths['sm'];
@endphp

<div
    x-data="{ open: false }"
    x-on:open-modal.window="if ($event.detail === '{{ $name }}' || $event.detail?.name === '{{ $name }}') { window.dispatchEvent(new CustomEvent('kk-close-popups', { detail: '{{ $name }}' })); open = true; }"
    x-on:close-modal.window="if (!$event.detail || $event.detail === '{{ $name }}' || $event.detail?.name === '{{ $name }}') open = false"
    x-on:kk-close-popups.window="if ($event.detail !== '{{ $name }}') open = false"
    x-on:keydown.escape.window="if (open) open = false"
>
    <template x-teleport="body">
        <div
            x-show="open"
            x-cloak
            class="fixed inset-0 z-[90] flex items-center justify-center p-3 sm:p-4"
            role="dialog"
            aria-modal="true"
            @if($title) aria-label="{{ $title }}" @endif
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
                class="relative z-10 flex max-h-[82dvh] w-full {{ $widthClass }} flex-col overflow-hidden rounded-2xl border border-kk-border bg-kk-card text-kk-text kk-elevated-shadow"
            >
                @if ($title || isset($header))
                    <div class="flex items-start justify-between gap-2.5 border-b border-kk-border px-4 py-3">
                        <div class="min-w-0">
                            @isset($header)
                                {{ $header }}
                            @else
                                <h2 class="text-sm font-bold text-kk-text">{{ $title }}</h2>
                                @if ($subtitle)
                                    <p class="mt-0.5 text-xs text-kk-text-secondary">{{ $subtitle }}</p>
                                @endif
                            @endisset
                        </div>

                        <button
                            type="button"
                            @click="open = false"
                            class="kk-interactive flex h-8 w-8 shrink-0 items-center justify-center rounded-xl text-kk-text-secondary hover:bg-kk-elevated hover:text-kk-text cursor-pointer"
                            aria-label="{{ __('kaskelas.actions.close') }}"
                        >
                            <svg class="h-4.5 w-4.5" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                            </svg>
                        </button>
                    </div>
                @endif

                <div class="kk-scroll-thin flex-1 overflow-y-auto {{ $bodyClass }}">
                    {{ $slot }}
                </div>

                @isset($footer)
                    <div class="border-t border-kk-border bg-kk-bg-secondary/60 px-4 py-3">
                        {{ $footer }}
                    </div>
                @endisset
            </div>
        </div>
    </template>
</div>
