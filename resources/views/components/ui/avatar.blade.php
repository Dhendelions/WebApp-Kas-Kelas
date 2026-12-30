@props([
    'name' => 'Pengguna KasKelas',
    'src' => null,
    'size' => 'md',
    'online' => false,
    'accentRing' => false,
])

@php
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    $initials = $initials !== '' ? $initials : 'KK';

    $sizes = [
        'xs' => 'h-7 w-7 text-[11px]',
        'sm' => 'h-9 w-9 text-xs',
        'md' => 'h-11 w-11 text-sm',
        'lg' => 'h-14 w-14 text-base',
    ];

    $dotSizes = [
        'xs' => 'h-2 w-2',
        'sm' => 'h-2.5 w-2.5',
        'md' => 'h-3 w-3',
        'lg' => 'h-3.5 w-3.5',
    ];

    $ringClass = $accentRing ? 'ring-2 ring-kk-accent ring-offset-2 ring-offset-kk-bg' : 'border border-kk-border';
@endphp

<div {{ $attributes->merge(['class' => 'relative inline-flex shrink-0 items-center justify-center rounded-full']) }}>
    @if ($src)
        <img
            src="{{ $src }}"
            alt="{{ $name }}"
            class="{{ $sizes[$size] ?? $sizes['md'] }} {{ $ringClass }} rounded-full object-cover"
        >
    @else
        <div
            class="{{ $sizes[$size] ?? $sizes['md'] }} {{ $ringClass }} flex items-center justify-center rounded-full bg-kk-accent-soft text-kk-accent font-bold select-none"
            aria-label="{{ $name }}"
        >
            {{ $initials }}
        </div>
    @endif

    @if ($online)
        <span
            class="absolute bottom-0 right-0 {{ $dotSizes[$size] ?? $dotSizes['md'] }} rounded-full bg-kk-income ring-2 ring-kk-card"
            aria-label="Aktif"
        ></span>
    @endif
</div>
