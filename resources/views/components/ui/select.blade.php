@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'hint' => null,
    'error' => null,
    'required' => false,
    'placeholder' => null,
    'options' => [],
])

@php
    $selectId = $id ?? ($name ? 'select-' . $name : 'select-' . uniqid());
    $hasError = filled($error);
    $borderClass = $hasError
        ? 'border-kk-expense focus:border-kk-expense focus:ring-2 focus:ring-kk-expense/25'
        : 'border-kk-border focus:border-kk-accent focus:ring-2 focus:ring-kk-accent/25';
@endphp

<div class="w-full min-w-0 space-y-1.5">
    @if ($label)
        <label for="{{ $selectId }}" class="block text-xs font-semibold text-kk-text-secondary">
            {{ $label }}
            @if ($required)
                <span class="text-kk-expense" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <div class="relative w-full">
        <select
            id="{{ $selectId }}"
            @if($name) name="{{ $name }}" @endif
            @if($required) required @endif
            {{ $attributes->merge([
                'class' => "min-h-[44px] w-full appearance-none rounded-xl border bg-kk-input pl-3 pr-10 py-2.5 text-sm text-kk-text transition-colors duration-150 focus:outline-none disabled:opacity-60 {$borderClass}",
            ]) }}
        >
            @if ($placeholder)
                <option value="">{{ $placeholder }}</option>
            @endif

            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}">{{ $optionLabel }}</option>
            @endforeach

            {{ $slot }}
        </select>

        <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-kk-text-secondary" aria-hidden="true">
            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
            </svg>
        </span>
    </div>

    @if ($hasError)
        <p class="text-xs font-medium text-kk-expense">{{ $error }}</p>
    @elseif ($hint)
        <p class="text-xs text-kk-text-muted">{{ $hint }}</p>
    @endif
</div>
