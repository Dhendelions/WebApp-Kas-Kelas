@props([
    'href' => null,
    'danger' => false,
    'type' => 'button',
])

@php
    $classes = 'flex min-h-[40px] w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left text-xs font-medium transition-colors cursor-pointer ' .
        ($danger
            ? 'text-kk-expense hover:bg-kk-expense-soft'
            : 'text-kk-text hover:bg-kk-card');
@endphp

@if ($href)
    <a href="{{ $href }}" role="menuitem" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" role="menuitem" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
