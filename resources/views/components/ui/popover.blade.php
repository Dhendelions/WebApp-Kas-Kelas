@props([
    'align' => 'right',
    'width' => 'w-72',
])

@php
    $alignClass = $align === 'left' ? 'left-0 origin-top-left' : 'right-0 origin-top-right';
@endphp

<div x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false" class="relative inline-block">
    <div @click="open = !open" class="inline-flex">
        {{ $trigger }}
    </div>

    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="absolute z-40 mt-2 {{ $alignClass }} {{ $width }} max-w-[calc(100vw-1.5rem)] rounded-2xl border border-kk-border bg-kk-elevated p-3.5 text-kk-text kk-elevated-shadow"
    >
        {{ $slot }}
    </div>
</div>
