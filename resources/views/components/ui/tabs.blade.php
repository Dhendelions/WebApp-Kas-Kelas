@props([
    'label' => 'Navigasi tab grup',
])

<nav aria-label="{{ $label }}" role="tablist" {{ $attributes->merge(['class' => 'kk-scroll-thin flex w-full items-center justify-start gap-1 overflow-x-auto border-t border-kk-border/50 px-2 sm:justify-center sm:gap-2 sm:px-4 md:grid md:grid-cols-3 lg:grid-cols-6']) }}>
    {{ $slot }}
</nav>
