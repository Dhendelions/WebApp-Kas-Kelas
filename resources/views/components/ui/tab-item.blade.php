@props([
    'active' => false,
    'href' => null,
    'badge' => null,
])

@php
    $classes = 'kk-interactive flex min-h-[42px] shrink-0 items-center justify-center gap-1.5 border-b-2 px-3 sm:px-3.5 md:w-full md:px-2 py-2 text-[11px] sm:text-xs font-semibold whitespace-nowrap cursor-pointer ' .
        ($active
            ? 'border-kk-accent text-kk-accent'
            : 'border-transparent text-kk-text-secondary hover:text-kk-text');
@endphp

@if ($href)
    <a href="{{ $href }}" role="tab" aria-selected="{{ $active ? 'true' : 'false' }}" @if($active) aria-current="page" @endif {{ $attributes->merge(['class' => $classes]) }}>
        <span class="flex items-center gap-1.5 whitespace-nowrap">{{ $slot }}</span>
        @if (filled($badge))
            <span class="rounded-full px-1.5 py-0.5 text-[10px] leading-none {{ $active ? 'bg-kk-accent text-kk-accent-contrast' : 'bg-kk-accent-soft text-kk-accent' }}">
                {{ $badge }}
            </span>
        @endif
    </a>
@else
    <button type="button" role="tab" aria-selected="{{ $active ? 'true' : 'false' }}" @if($active) aria-current="page" @endif {{ $attributes->merge(['class' => $classes]) }}>
        <span class="flex items-center gap-1.5 whitespace-nowrap">{{ $slot }}</span>
        @if (filled($badge))
            <span class="rounded-full px-1.5 py-0.5 text-[10px] leading-none {{ $active ? 'bg-kk-accent text-kk-accent-contrast' : 'bg-kk-accent-soft text-kk-accent' }}">
                {{ $badge }}
            </span>
        @endif
    </button>
@endif
