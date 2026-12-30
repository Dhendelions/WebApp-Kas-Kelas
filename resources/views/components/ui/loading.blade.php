@props([
    'variant' => 'spinner',
    'label' => 'Memuat data...',
])

@if ($variant === 'spinner')
    <div {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 text-sm text-kk-text-secondary']) }} role="status" aria-live="polite">
        <svg class="h-5 w-5 animate-spin text-kk-accent shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
            <path class="opacity-85" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
        </svg>
        @if ($label)
            <span class="text-xs font-medium">{{ $label }}</span>
        @endif
    </div>
@elseif ($variant === 'list')
    <div {{ $attributes->merge(['class' => 'space-y-3']) }} role="status" aria-label="{{ $label }}">
        @for ($i = 0; $i < 3; $i++)
            <div class="flex items-center gap-3 rounded-2xl border border-kk-border bg-kk-card p-3.5 animate-pulse">
                <div class="h-11 w-11 shrink-0 rounded-full bg-kk-elevated"></div>
                <div class="min-w-0 flex-1 space-y-2">
                    <div class="h-3.5 w-2/3 rounded-full bg-kk-elevated"></div>
                    <div class="h-3 w-1/2 rounded-full bg-kk-bg-secondary"></div>
                </div>
                <div class="h-4 w-16 shrink-0 rounded-full bg-kk-elevated"></div>
            </div>
        @endfor
    </div>
@else
    <div {{ $attributes->merge(['class' => 'rounded-2xl border border-kk-border bg-kk-card p-4 space-y-3 animate-pulse']) }} role="status" aria-label="{{ $label }}">
        <div class="h-4 w-1/3 rounded-full bg-kk-elevated"></div>
        <div class="h-7 w-1/2 rounded-lg bg-kk-elevated"></div>
        <div class="h-3 w-full rounded-full bg-kk-bg-secondary"></div>
    </div>
@endif
