@props([
    'type' => 'income',
    'title' => '',
    'category' => null,
    'amount' => 'Rp 0',
    'date' => '',
    'recorder' => null,
    'visibility' => 'Publik Grup',
    'visibilityVariant' => 'neutral',
    'hasReceipt' => false,
])

@php
    $isIncome = $type === 'income';
@endphp

<div {{ $attributes->merge(['class' => 'flex items-start justify-between gap-3 rounded-2xl border border-kk-border bg-kk-card p-3.5 kk-card-shadow transition-colors hover:border-kk-accent/35']) }}>
    <div class="flex min-w-0 flex-1 items-start gap-3">
        <div
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $isIncome ? 'bg-kk-income-soft text-kk-income' : 'bg-kk-expense-soft text-kk-expense' }}"
            aria-hidden="true"
        >
            @if ($isIncome)
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 17a.75.75 0 01-.75-.75V5.612L5.29 9.77a.75.75 0 01-1.08-1.04l5.25-5.5a.75.75 0 011.08 0l5.25 5.5a.75.75 0 11-1.08 1.04l-3.96-4.158V16.25A.75.75 0 0110 17z" clip-rule="evenodd" />
                </svg>
            @else
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 3a.75.75 0 01.75.75v10.638l3.96-4.158a.75.75 0 111.08 1.04l-5.25 5.5a.75.75 0 01-1.08 0l-5.25-5.5a.75.75 0 111.08-1.04l3.96 4.158V3.75A.75.75 0 0110 3z" clip-rule="evenodd" />
                </svg>
            @endif
        </div>

        <div class="min-w-0 flex-1 space-y-1">
            <div class="flex flex-wrap items-center gap-1.5">
                <p class="truncate text-sm font-semibold text-kk-text">{{ $title }}</p>
                @if ($category)
                    <x-ui.badge variant="neutral" size="xs">{{ $category }}</x-ui.badge>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] text-kk-text-secondary">
                <span>{{ $date }}</span>
                @if ($recorder)
                    <span aria-hidden="true">•</span>
                    <span class="truncate">Oleh {{ $recorder }}</span>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                <x-ui.badge :variant="$visibilityVariant" size="xs">{{ $visibility }}</x-ui.badge>
                @if ($hasReceipt)
                    <x-ui.badge variant="info" size="xs">Bukti terlampir</x-ui.badge>
                @endif
            </div>
        </div>
    </div>

    <div class="shrink-0 text-right">
        <p class="kk-tabular text-sm font-bold {{ $isIncome ? 'text-kk-income' : 'text-kk-expense' }}">
            {{ $isIncome ? '+' : '-' }}{{ $amount }}
        </p>
        @isset($actions)
            <div class="mt-1.5 flex justify-end">
                {{ $actions }}
            </div>
        @endisset
    </div>
</div>
