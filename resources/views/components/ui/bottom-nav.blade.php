@props([
    'label' => 'Navigasi utama',
])

<nav
    aria-label="{{ $label }}"
    {{ $attributes->merge([
        'class' => 'lg:hidden fixed inset-x-0 bottom-0 z-30 border-t border-kk-border bg-kk-card/95 backdrop-blur-md pb-[env(safe-area-inset-bottom)]',
    ]) }}
>
    <div class="mx-auto grid h-16 max-w-lg grid-cols-3 items-center px-2">
        {{ $slot }}
    </div>
</nav>
