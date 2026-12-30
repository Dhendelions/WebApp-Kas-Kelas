@props([
    'series' => [
        ['label' => 'M1', 'income' => 450000, 'expense' => 120000],
        ['label' => 'M2', 'income' => 380000, 'expense' => 210000],
        ['label' => 'M3', 'income' => 520000, 'expense' => 165000],
        ['label' => 'M4', 'income' => 300000, 'expense' => 95000],
    ],
])

@php
    $maxVal = 1;
    foreach ($series as $item) {
        $maxVal = max($maxVal, (int) $item['income'], (int) $item['expense']);
    }
    $chartHeight = 112;
@endphp

<div class="w-full space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="text-xs font-semibold text-kk-text-secondary">{{ __('kaskelas.finance.weekly_title') }} (IDR)</p>
        <div class="flex items-center gap-3 text-[11px] font-semibold">
            <span class="inline-flex items-center gap-1.5 text-kk-income">
                <span class="h-2.5 w-2.5 rounded-sm bg-kk-income" aria-hidden="true"></span>
                {{ __('kaskelas.finance.income_label') }}
            </span>
            <span class="inline-flex items-center gap-1.5 text-kk-expense">
                <span class="h-2.5 w-2.5 rounded-sm bg-kk-expense" aria-hidden="true"></span>
                {{ __('kaskelas.finance.expense_label') }}
            </span>
        </div>
    </div>

    <div class="w-full overflow-hidden rounded-xl border border-kk-border bg-kk-bg-secondary/60 p-3">
        <svg viewBox="0 0 320 140" class="h-36 w-full" role="img" aria-label="{{ __('kaskelas.finance.weekly_title') }}">
            {{-- Horizontal grid lines using semantic border token --}}
            <line x1="8" y1="16" x2="312" y2="16" stroke="var(--kk-border)" stroke-dasharray="3 3" stroke-width="1" />
            <line x1="8" y1="64" x2="312" y2="64" stroke="var(--kk-border)" stroke-dasharray="3 3" stroke-width="1" />
            <line x1="8" y1="112" x2="312" y2="112" stroke="var(--kk-border)" stroke-width="1" />

            @foreach ($series as $idx => $bar)
                @php
                    $groupX = 24 + ($idx * 74);
                    $incH = max(4, (int) round(($bar['income'] / $maxVal) * ($chartHeight - 20)));
                    $expH = max(4, (int) round(($bar['expense'] / $maxVal) * ($chartHeight - 20)));
                    $incY = 112 - $incH;
                    $expY = 112 - $expH;
                @endphp
                <rect x="{{ $groupX }}" y="{{ $incY }}" width="18" height="{{ $incH }}" rx="5" fill="var(--kk-income)" />
                <rect x="{{ $groupX + 22 }}" y="{{ $expY }}" width="18" height="{{ $expH }}" rx="5" fill="var(--kk-expense)" />
                <text x="{{ $groupX + 20 }}" y="131" text-anchor="middle" fill="var(--kk-text-secondary)" font-size="11" font-weight="600">
                    {{ $bar['label'] }}
                </text>
            @endforeach
        </svg>
    </div>
</div>
