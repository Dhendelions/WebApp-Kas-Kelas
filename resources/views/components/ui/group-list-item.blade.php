@props([
    'name' => 'XII IPA 2',
    'preview' => '',
    'time' => '',
    'unread' => 0,
    'balance' => null,
    'adminOnlyBalance' => false,
    'href' => null,
])

<div {{ $attributes->merge(['class' => 'kk-interactive flex items-center gap-3 px-4 py-3 hover:bg-kk-bg-secondary/65']) }}>
    <x-ui.avatar :name="$name" size="md" />

    <div class="min-w-0 flex-1 space-y-0.5">
        <div class="flex items-center justify-between gap-2">
            <h3 class="truncate text-sm font-semibold text-kk-text">{{ $name }}</h3>
            <span class="shrink-0 text-xs font-normal kk-tabular {{ (int) $unread > 0 ? 'text-kk-accent font-medium' : 'text-kk-text-secondary' }}">
                {{ $time }}
            </span>
        </div>

        <div class="flex items-center justify-between gap-2">
            <p class="truncate text-xs text-kk-text-secondary">{{ $preview }}</p>
            @if ((int) $unread > 0)
                <span class="flex h-5 min-w-[20px] shrink-0 items-center justify-center rounded-full bg-kk-accent px-1.5 text-[11px] font-semibold text-kk-accent-contrast kk-tabular">
                    {{ $unread }}
                </span>
            @endif
        </div>

        <div class="flex items-center gap-1.5 pt-0.5">
            @if ($adminOnlyBalance)
                <span class="inline-flex items-center gap-1 text-[11px] font-medium text-kk-text-secondary">
                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 1a4.5 4.5 0 00-4.5 4.5V9H5a2 2 0 00-2 2v6a2 2 0 002 2h10a2 2 0 002-2v-6a2 2 0 00-2-2h-.5V5.5A4.5 4.5 0 0010 1zm3 8V5.5a3 3 0 10-6 0V9h6z" clip-rule="evenodd" />
                    </svg>
                    {{ __('kaskelas.home.admin_only_balance') }}
                </span>
            @elseif ($balance)
                <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-kk-accent kk-tabular">
                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M2.5 4A1.5 1.5 0 001 5.5V6h18v-.5A1.5 1.5 0 0017.5 4h-15zM19 7.5H1v7A1.5 1.5 0 002.5 16h15a1.5 1.5 0 001.5-1.5v-7zM14 11a1 1 0 100 2h2a1 1 0 100-2h-2z" />
                    </svg>
                    {{ __('kaskelas.home.balance_prefix') }} {{ $balance }}
                </span>
            @endif
        </div>
    </div>
</div>
