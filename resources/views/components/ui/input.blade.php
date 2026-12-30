@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'type' => 'text',
    'hint' => null,
    'error' => null,
    'prefix' => null,
    'suffix' => null,
    'required' => false,
])

@php
    $inputId = $id ?? ($name ? 'input-' . $name : 'input-' . uniqid());
    $hasError = filled($error);
    $borderClass = $hasError
        ? 'border-kk-expense focus-within:border-kk-expense focus-within:ring-2 focus-within:ring-kk-expense/25'
        : 'border-kk-border focus-within:border-kk-accent focus-within:ring-2 focus-within:ring-kk-accent/25';
@endphp

<div class="w-full min-w-0 space-y-1.5">
    @if ($label)
        <label for="{{ $inputId }}" class="block text-xs font-semibold text-kk-text-secondary">
            {{ $label }}
            @if ($required)
                <span class="text-kk-expense" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <div class="flex min-h-[44px] w-full items-center rounded-xl border bg-kk-input px-3 transition-colors duration-150 {{ $borderClass }}">
        @if ($prefix)
            <span class="mr-2 shrink-0 text-sm font-medium text-kk-text-secondary">{{ $prefix }}</span>
        @elseif (isset($leading))
            <div class="mr-2 shrink-0 text-kk-text-secondary">{{ $leading }}</div>
        @endif

        <input
            id="{{ $inputId }}"
            @if($name) name="{{ $name }}" @endif
            type="{{ $type }}"
            @if($required) required @endif
            {{ $attributes->merge([
                'class' => 'w-full min-w-0 bg-transparent py-2.5 text-sm text-kk-text placeholder:text-kk-text-muted focus:outline-none disabled:opacity-60',
            ]) }}
        >

        @if ($suffix)
            <span class="ml-2 shrink-0 text-sm font-medium text-kk-text-secondary">{{ $suffix }}</span>
        @elseif (isset($trailing))
            <div class="ml-2 shrink-0 text-kk-text-secondary">{{ $trailing }}</div>
        @endif
    </div>

    @if ($hasError)
        <p class="text-xs font-medium text-kk-expense">{{ $error }}</p>
    @elseif ($hint)
        <p class="text-xs text-kk-text-muted">{{ $hint }}</p>
    @endif
</div>
