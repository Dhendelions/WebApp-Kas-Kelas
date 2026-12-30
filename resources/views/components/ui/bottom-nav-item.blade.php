@props([
    'active' => false,
    'href' => null,
    'label' => '',
    'badge' => null,
])

@php
    $classes = 'relative flex min-h-[48px] flex-col items-center justify-center gap-1 rounded-xl px-2 py-1.5 text-[11px] font-semibold transition-colors cursor-pointer ' .
        ($active ? 'text-kk-accent' : 'text-kk-text-secondary hover:text-kk-text');
@endphp

@if ($href)
    <a href="{{ $href }}" @if($active) aria-current="page" @endif {{ $attributes->merge(['class' => $classes]) }}>
        <span class="relative flex h-6 w-10 items-center justify-center rounded-full {{ $active ? 'bg-kk-accent-soft' : '' }}">
            {{ $slot }}
            @if (filled($badge))
                <span class="absolute -right-0.5 -top-0.5 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-kk-expense px-1 text-[10px] font-bold text-white">
                    {{ $badge }}
                </span>
            @endif
        </span>
        <span class="truncate">{{ $label }}</span>
    </a>
@else
    <button type="button" @if($active) aria-current="page" @endif {{ $attributes->merge(['class' => $classes]) }}>
        <span class="relative flex h-6 w-10 items-center justify-center rounded-full {{ $active ? 'bg-kk-accent-soft' : '' }}">
            {{ $slot }}
            @if (filled($badge))
                <span class="absolute -right-0.5 -top-0.5 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-kk-expense px-1 text-[10px] font-bold text-white">
                    {{ $badge }}
                </span>
            @endif
        </span>
        <span class="truncate">{{ $label }}</span>
    </button>
@endif
