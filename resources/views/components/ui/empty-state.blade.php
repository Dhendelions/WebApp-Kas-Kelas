@props([
    'title' => 'Belum ada data',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-2xl border border-dashed border-kk-border bg-kk-bg-secondary/60 px-5 py-8 text-center']) }}>
    <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-kk-elevated text-kk-accent border border-kk-border">
        @isset($icon)
            {{ $icon }}
        @else
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V7a2 2 0 00-2-2H6a2 2 0 00-2 2v6m16 0v4a2 2 0 01-2 2H6a2 2 0 01-2-2v-4m16 0h-4.586a1 1 0 00-.707.293l-1.414 1.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293L9.293 13.293A1 1 0 008.586 13H4" />
            </svg>
        @endisset
    </div>

    <h3 class="text-sm font-semibold text-kk-text">{{ $title }}</h3>

    @if ($description)
        <p class="mt-1 max-w-xs text-xs leading-relaxed text-kk-text-secondary">{{ $description }}</p>
    @endif

    @isset($action)
        <div class="mt-4">
            {{ $action }}
        </div>
    @endisset
</div>
