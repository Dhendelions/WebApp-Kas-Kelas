@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
    'loading' => false,
    'disabled' => false,
    'fullWidth' => false,
])

@php
    $base = 'inline-flex items-center justify-center gap-2 font-semibold rounded-xl transition-all duration-150 ease-out active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-kk-accent disabled:opacity-55 disabled:pointer-events-none select-none cursor-pointer';

    $variants = [
        'primary' => 'bg-kk-accent hover:bg-kk-accent-hover text-kk-accent-contrast shadow-xs',
        'secondary' => 'bg-kk-elevated hover:bg-kk-bg-secondary text-kk-text border border-kk-border',
        'outline' => 'bg-transparent hover:bg-kk-accent-soft text-kk-accent border border-kk-accent/40',
        'ghost' => 'bg-transparent hover:bg-kk-elevated text-kk-text-secondary hover:text-kk-text',
        'danger' => 'bg-kk-expense hover:opacity-90 text-white shadow-xs',
        'income' => 'bg-kk-income-soft hover:bg-kk-income/20 text-kk-income border border-kk-income/30',
        'expense' => 'bg-kk-expense-soft hover:bg-kk-expense/20 text-kk-expense border border-kk-expense/30',
    ];

    $sizes = [
        'sm' => 'min-h-[38px] px-3 py-1.5 text-xs',
        'md' => 'min-h-[44px] px-4 py-2.5 text-sm',
        'lg' => 'min-h-[48px] px-5 py-3 text-base',
        'icon' => 'min-h-[44px] min-w-[44px] p-2.5 text-sm',
    ];

    $classes = implode(' ', [
        $base,
        $variants[$variant] ?? $variants['primary'],
        $sizes[$size] ?? $sizes['md'],
        $fullWidth ? 'w-full' : '',
    ]);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button
        type="{{ $type }}"
        @if($disabled || $loading) disabled @endif
        {{ $attributes->merge(['class' => $classes]) }}
    >
        @if ($loading)
            <svg class="h-4 w-4 animate-spin shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                <path class="opacity-85" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
            </svg>
        @endif
        {{ $slot }}
    </button>
@endif
