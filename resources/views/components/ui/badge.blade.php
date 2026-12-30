@props([
    'variant' => 'neutral',
    'size' => 'sm',
    'dot' => false,
])

@php
    $variants = [
        'neutral' => 'bg-kk-elevated text-kk-text-secondary border border-kk-border',
        'accent' => 'bg-kk-accent-soft text-kk-accent border border-kk-accent/25',
        'income' => 'bg-kk-income-soft text-kk-income border border-kk-income/25',
        'expense' => 'bg-kk-expense-soft text-kk-expense border border-kk-expense/25',
        'warning' => 'bg-kk-warning-soft text-kk-warning border border-kk-warning/30',
        'info' => 'bg-kk-info-soft text-kk-info border border-kk-info/25',
        'admin' => 'bg-kk-accent-soft text-kk-accent border border-kk-accent/30',
        'member' => 'bg-kk-elevated text-kk-text-secondary border border-kk-border',
    ];

    $sizes = [
        'xs' => 'px-2 py-0.5 text-[11px] leading-4',
        'sm' => 'px-2.5 py-0.5 text-xs leading-4',
        'md' => 'px-3 py-1 text-xs leading-5',
    ];

    $classes = implode(' ', [
        'inline-flex items-center gap-1.5 rounded-full font-semibold whitespace-nowrap shrink-0',
        $variants[$variant] ?? $variants['neutral'],
        $sizes[$size] ?? $sizes['sm'],
    ]);
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    @if ($dot)
        <span class="h-1.5 w-1.5 rounded-full bg-current shrink-0" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</span>
