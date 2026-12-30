@props([
    'variant' => 'default',
    'padding' => 'md',
    'interactive' => false,
])

@php
    $variants = [
        'default' => 'bg-kk-card border border-kk-border kk-card-shadow',
        'secondary' => 'bg-kk-bg-secondary border border-kk-border',
        'elevated' => 'bg-kk-elevated border border-kk-border kk-elevated-shadow',
    ];

    $paddings = [
        'none' => '',
        'sm' => 'p-3',
        'md' => 'p-4',
        'lg' => 'p-5',
    ];

    $interactiveClass = $interactive
        ? 'transition-colors duration-150 hover:border-kk-accent/50 active:scale-[0.995]'
        : '';

    $classes = implode(' ', array_filter([
        'rounded-2xl text-kk-text min-w-0',
        $variants[$variant] ?? $variants['default'],
        $paddings[$padding] ?? $paddings['md'],
        $interactiveClass,
    ]));
@endphp

<div {{ $attributes->merge(['class' => $classes]) }}>
    @isset($header)
        <div class="mb-3 flex items-center justify-between gap-3">
            {{ $header }}
        </div>
    @endisset

    {{ $slot }}

    @isset($footer)
        <div class="mt-4 pt-3 border-t border-kk-border">
            {{ $footer }}
        </div>
    @endisset
</div>
