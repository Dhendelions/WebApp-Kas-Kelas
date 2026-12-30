<div class="min-h-dvh pb-16">
    <x-group-workspace-header
        :group="$group"
        active-tab="finance"
        :member-count="$memberCount"
    />

    <main class="kk-page-transition mx-auto w-full max-w-lg lg:max-w-4xl space-y-4 px-3 sm:px-4 py-4">
        <section aria-labelledby="finance-page-title" class="flex items-center gap-3 rounded-2xl border border-kk-accent/20 bg-kk-accent-soft/30 p-4 shadow-xs">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-kk-accent/20 bg-kk-card text-kk-accent">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 19V5M4 19h16M7 15l4-4 3 2 5-6" />
                </svg>
            </div>
            <div class="min-w-0">
                <h2 id="finance-page-title" class="font-display text-xl font-bold leading-tight text-kk-text sm:text-2xl">{{ __('kaskelas.finance.title') }}</h2>
                <p class="mt-1 text-xs leading-relaxed text-kk-text-secondary">{{ __('kaskelas.finance.subtitle') }}</p>
            </div>
        </section>

        {{-- Month/Year Filter & Read-Only Export Action --}}
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div class="grid flex-1 min-w-[200px] grid-cols-2 gap-2">
                <x-ui.select label="{{ __('kaskelas.finance.month') }}" name="month" wire:model.live="month">
                    @for ($mVal = 1; $mVal <= 12; $mVal++)
                        <option value="{{ $mVal }}">{{ \Carbon\CarbonImmutable::create($year, $mVal, 1)->translatedFormat('F') }}</option>
                    @endfor
                </x-ui.select>

                <x-ui.select label="{{ __('kaskelas.finance.year') }}" name="year" wire:model.live="year">
                    @for ($y = now()->year + 1; $y >= 2023; $y--)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endfor
                </x-ui.select>
            </div>

            <x-ui.button variant="primary" wire:click="openExportSheet">
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="M10.75 2.75a.75.75 0 00-1.5 0v8.614L6.295 8.235a.75.75 0 10-1.09 1.03l4.25 4.5a.75.75 0 001.09 0l4.25-4.5a.75.75 0 00-1.09-1.03l-2.955 3.129V2.75z" />
                    <path d="M3.5 12.75a.75.75 0 00-1.5 0v2.5A2.75 2.75 0 004.75 18h10.5A2.75 2.75 0 0018 15.25v-2.5a.75.75 0 00-1.5 0v2.5c0 .69-.56 1.25-1.25 1.25H4.75c-.69 0-1.25-.56-1.25-1.25v-2.5z" />
                </svg>
                <span>{{ __('kaskelas.actions.export') }}</span>
            </x-ui.button>
        </div>

        @if ($isArchive)
            <div class="flex items-center gap-2 rounded-xl border border-kk-border/70 bg-kk-bg-secondary px-3 py-2 text-xs text-kk-text-secondary">
                <x-ui.badge variant="neutral" size="xs">Arsip</x-ui.badge>
                <span>Periode sebelumnya bersifat baca saja.</span>
            </div>
        @endif

        @if (! $summary['can_view_summary'])
            {{-- Member Privacy Lock when balance_visibility is admin_only --}}
            <x-ui.card variant="default" padding="lg" class="space-y-3 text-center">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-kk-warning-soft text-kk-warning">
                    <svg class="h-6 w-6" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 1a4.5 4.5 0 00-4.5 4.5V9H5a2 2 0 00-2 2v6a2 2 0 002 2h10a2 2 0 002-2v-6a2 2 0 00-2-2h-.5V5.5A4.5 4.5 0 0010 1zm3 8V5.5a3 3 0 10-6 0V9h6z" clip-rule="evenodd" />
                    </svg>
                </div>
                <div class="space-y-1">
                    <x-ui.badge variant="warning" size="sm" :dot="true">{{ __('kaskelas.visibility.admin_only') }}</x-ui.badge>
                    <h2 class="text-base font-bold text-kk-text">{{ __('kaskelas.finance.privacy_lock_title') }}</h2>
                    <p class="text-xs leading-relaxed text-kk-text-secondary">
                        {{ __('kaskelas.finance.privacy_lock_desc') }}
                    </p>
                </div>
            </x-ui.card>
        @else
            {{-- Prominent Read-Only Balance Card --}}
            <article class="rounded-2xl border border-kk-border/70 bg-kk-card p-4 shadow-xs space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-kk-text-secondary">{{ __('kaskelas.finance.current_balance') }}</p>
                        <p class="font-display mt-1 text-[26px] sm:text-[28px] font-bold leading-9 tracking-tight text-kk-income kk-tabular">
                            {{ \App\Services\FinanceLedgerService::formatIdr((int) $summary['current_balance']) }}
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 border-t border-kk-border/50 pt-3">
                    <div class="space-y-0.5">
                        <span class="flex items-center gap-1 text-xs text-kk-text-secondary">
                            <span class="text-kk-income font-bold" aria-hidden="true">↓</span>
                            {{ __('kaskelas.finance.total_income') }}
                        </span>
                        <span class="block text-sm sm:text-base font-semibold text-kk-income kk-tabular">
                            +{{ \App\Services\FinanceLedgerService::formatIdr((int) $summary['total_income']) }}
                        </span>
                    </div>
                    <div class="space-y-0.5">
                        <span class="flex items-center gap-1 text-xs text-kk-text-secondary">
                            <span class="text-kk-expense font-bold" aria-hidden="true">↑</span>
                            {{ __('kaskelas.finance.total_expense') }}
                        </span>
                        <span class="block text-sm sm:text-base font-semibold text-kk-expense kk-tabular">
                            -{{ \App\Services\FinanceLedgerService::formatIdr((int) $summary['total_expense']) }}
                        </span>
                    </div>
                </div>
            </article>

            {{-- Weekly Income vs Expense Chart --}}
            <x-ui.card variant="default" padding="md">
                <x-ui.weekly-chart :series="$summary['weekly_series']" />
            </x-ui.card>

            {{-- General Financial Report Summary with Donut Proportion Diagram --}}
            @php
                $circumference = 238.76;
                $incDash = round(($incomePct / 100) * $circumference, 1);
                $expDash = round(($expensePct / 100) * $circumference, 1);
            @endphp
            <section class="rounded-2xl border border-kk-border/70 bg-kk-card p-4 shadow-xs space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-semibold text-kk-text">{{ __('kaskelas.finance.report_summary') }}</h2>
                </div>

                <div class="flex items-center gap-4">
                    <div class="relative flex h-24 w-24 shrink-0 items-center justify-center" role="img" aria-label="{{ __('kaskelas.finance.proportion_badge') }}">
                        <svg class="h-24 w-24 -rotate-90" viewBox="0 0 100 100">
                            <circle cx="50" cy="50" r="38" fill="none" stroke-width="12" stroke="var(--kk-bg-input)"></circle>
                            @if ($incDash > 0)
                                <circle cx="50" cy="50" r="38" fill="none" stroke-width="12" stroke-linecap="round" stroke-dasharray="{{ $incDash }} {{ $circumference }}" stroke-dashoffset="0" stroke="var(--kk-income)"></circle>
                            @endif
                            @if ($expDash > 0)
                                <circle cx="50" cy="50" r="38" fill="none" stroke-width="12" stroke-linecap="round" stroke-dasharray="{{ $expDash }} {{ $circumference }}" stroke-dashoffset="-{{ $incDash }}" stroke="var(--kk-expense)"></circle>
                            @endif
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                            <span class="font-display text-sm font-bold text-kk-text kk-tabular">{{ round($incomePct) }}%</span>
                            <span class="text-[10px] font-medium text-kk-text-secondary">
                                {{ ($summary['net_change'] ?? 0) >= 0 ? __('kaskelas.finance.surplus') : __('kaskelas.finance.deficit') }}
                            </span>
                        </div>
                    </div>

                    <div class="min-w-0 flex-1 space-y-1.5 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-1.5 text-kk-text-secondary">
                                <span class="h-2.5 w-2.5 rounded-full bg-kk-income shrink-0"></span>
                                {{ __('kaskelas.finance.income_label') }}
                            </span>
                            <span class="font-semibold text-kk-income kk-tabular">{{ number_format($incomePct, 1, ',', '.') }}%</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-1.5 text-kk-text-secondary">
                                <span class="h-2.5 w-2.5 rounded-full bg-kk-expense shrink-0"></span>
                                {{ __('kaskelas.finance.expense_label') }}
                            </span>
                            <span class="font-semibold text-kk-expense kk-tabular">{{ number_format($expensePct, 1, ',', '.') }}%</span>
                        </div>
                        <div class="flex items-center justify-between gap-2 border-t border-kk-border/50 pt-1.5">
                            <span class="text-kk-text-secondary">{{ __('kaskelas.finance.net_change') }}</span>
                            <span class="font-semibold text-kk-text kk-tabular">
                                {{ \App\Services\FinanceLedgerService::formatIdr((int) ($summary['net_change'] ?? 0)) }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2 border-t border-kk-border/50 pt-3 text-xs">
                    <div>
                        <p class="text-[11px] text-kk-text-secondary">{{ __('kaskelas.finance.tx_count_label') }}</p>
                        <p class="font-semibold text-kk-text kk-tabular">{{ __('kaskelas.finance.tx_recorded', ['count' => $summary['transaction_count']]) }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] text-kk-text-secondary">{{ __('kaskelas.finance.weekly_avg') }}</p>
                        <p class="font-semibold text-kk-income kk-tabular">{{ \App\Services\FinanceLedgerService::formatIdr((int) $weeklyAvgNet) }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] text-kk-text-secondary">{{ __('kaskelas.finance.data_access') }}</p>
                        <p class="font-semibold text-kk-text truncate">{{ $isAdmin ? __('kaskelas.finance.access_full_admin') : __('kaskelas.finance.access_public_group') }}</p>
                    </div>
                </div>
            </section>
        @endif

        {{-- Monthly Financial Comparison (Read-Only) --}}
        @if ($comparison['can_view'] ?? false)
            <section aria-label="{{ __('kaskelas.finance.monthly_comparison') }}" class="rounded-2xl border border-kk-border/70 bg-kk-card p-4 shadow-xs space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-semibold text-kk-text">{{ __('kaskelas.finance.monthly_comparison') }}</h2>
                    <span class="text-[11px] text-kk-text-secondary">{{ $comparison['previous_label'] }} → {{ $comparison['current_label'] }}</span>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div class="rounded-xl border border-kk-border/60 bg-kk-bg-secondary p-3 space-y-1">
                        <p class="text-[11px] text-kk-text-secondary">{{ __('kaskelas.finance.income_label') }}</p>
                        <p class="text-sm font-bold text-kk-income kk-tabular">{{ \App\Services\FinanceLedgerService::formatIdr($comparison['current_income']) }}</p>
                        <p class="text-[11px] text-kk-text-muted kk-tabular">
                            {{ __('kaskelas.finance.previous_short') }}: {{ \App\Services\FinanceLedgerService::formatIdr($comparison['previous_income']) }}
                            @if ($comparison['income_delta_pct'] !== null)
                                ({{ $comparison['income_delta_pct'] >= 0 ? '+' : '' }}{{ number_format($comparison['income_delta_pct'], 1, ',', '.') }}%)
                            @endif
                        </p>
                    </div>

                    <div class="rounded-xl border border-kk-border/60 bg-kk-bg-secondary p-3 space-y-1">
                        <p class="text-[11px] text-kk-text-secondary">{{ __('kaskelas.finance.expense_label') }}</p>
                        <p class="text-sm font-bold text-kk-expense kk-tabular">{{ \App\Services\FinanceLedgerService::formatIdr($comparison['current_expense']) }}</p>
                        <p class="text-[11px] text-kk-text-muted kk-tabular">
                            {{ __('kaskelas.finance.previous_short') }}: {{ \App\Services\FinanceLedgerService::formatIdr($comparison['previous_expense']) }}
                            @if ($comparison['expense_delta_pct'] !== null)
                                ({{ $comparison['expense_delta_pct'] >= 0 ? '+' : '' }}{{ number_format($comparison['expense_delta_pct'], 1, ',', '.') }}%)
                            @endif
                        </p>
                    </div>
                </div>
            </section>
        @endif

        {{-- Unified Read-Only Transaction History Card --}}
        <section aria-labelledby="finance-history-heading" class="overflow-hidden rounded-2xl border border-kk-border/70 bg-kk-card shadow-xs">
            <div class="space-y-3 border-b border-kk-border/50 px-4 pt-4 pb-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 id="finance-history-heading" class="text-base font-semibold text-kk-text">{{ __('kaskelas.finance.history_title') }}</h2>
                </div>

                <div class="flex items-center gap-2 overflow-x-auto pb-0.5">
                    <button
                        type="button"
                        wire:click="setTypeFilter('all')"
                        class="shrink-0 rounded-full px-3 py-1.5 text-xs font-medium transition-colors cursor-pointer {{ $typeFilter === 'all' ? 'bg-kk-accent text-kk-accent-contrast' : 'border border-kk-border bg-kk-card text-kk-text-secondary hover:text-kk-text' }}"
                    >
                        {{ __('kaskelas.finance.filter_all') }}
                    </button>
                    <button
                        type="button"
                        wire:click="setTypeFilter('income')"
                        class="shrink-0 rounded-full px-3 py-1.5 text-xs font-medium transition-colors cursor-pointer {{ $typeFilter === 'income' ? 'bg-kk-accent text-kk-accent-contrast' : 'border border-kk-border bg-kk-card text-kk-text-secondary hover:text-kk-text' }}"
                    >
                        {{ __('kaskelas.finance.filter_income') }}
                    </button>
                    <button
                        type="button"
                        wire:click="setTypeFilter('expense')"
                        class="shrink-0 rounded-full px-3 py-1.5 text-xs font-medium transition-colors cursor-pointer {{ $typeFilter === 'expense' ? 'bg-kk-expense text-white' : 'border border-kk-border bg-kk-card text-kk-text-secondary hover:text-kk-text' }}"
                    >
                        {{ __('kaskelas.finance.filter_expense') }}
                    </button>
                </div>
            </div>

            @if ($recentTransactions->isEmpty())
                <div class="p-4">
                    <x-ui.empty-state
                        title="{{ __('kaskelas.finance.empty_period_title') }}"
                        description="{{ $isAdmin ? __('kaskelas.finance.empty_period_desc_admin') : __('kaskelas.finance.empty_period_desc_member') }}"
                    />
                </div>
            @else
                <div class="kk-scroll-thin max-h-[410px] divide-y divide-kk-border/50 overflow-y-auto">
                    @foreach ($recentTransactions as $tx)
                        <div wire:key="fin-tx-{{ $tx->id }}" class="flex items-start gap-3 p-3.5">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full {{ $tx->isIncome() ? 'bg-kk-income-soft text-kk-income' : 'bg-kk-expense-soft text-kk-expense' }}" aria-hidden="true">
                                <span class="text-base font-bold">{{ $tx->isIncome() ? '↓' : '↑' }}</span>
                            </div>
                            <div class="min-w-0 flex-1 space-y-0.5">
                                <div class="flex items-start justify-between gap-2">
                                    <h3 class="truncate text-sm font-semibold text-kk-text">{{ $tx->description }}</h3>
                                    <span class="shrink-0 text-sm font-semibold kk-tabular {{ $tx->isIncome() ? 'text-kk-income' : 'text-kk-expense' }}">
                                        {{ $tx->isIncome() ? '+' : '-' }}{{ $tx->formattedAmount() }}
                                    </span>
                                </div>
                                <div class="flex flex-wrap items-center gap-2 text-xs text-kk-text-secondary">
                                    <span>{{ $tx->occurred_at->translatedFormat('d M Y') }}</span>
                                    @if ($tx->hasReceipt())
                                        <span class="font-medium text-kk-accent">{{ __('kaskelas.finance.receipt_tag') }}</span>
                                    @endif
                                    @if ($tx->visibility === 'admin_only')
                                        <span class="font-medium text-kk-warning">{{ __('kaskelas.finance.admin_only_tag') }}</span>
                                    @endif
                                </div>
                                <p class="text-xs text-kk-text-secondary">{{ __('kaskelas.finance.recorded_by', ['name' => $tx->recorder?->name ?? __('kaskelas.roles.admin')]) }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex items-center justify-between border-t border-kk-border/50 bg-kk-input/60 px-4 py-2 text-[11px] font-medium text-kk-text-secondary">
                    <span>{{ __('kaskelas.finance.showing_top', ['count' => min(5, $recentTransactions->count())]) }}</span>
                    <span class="font-semibold text-kk-accent kk-tabular">{{ __('kaskelas.finance.total_records', ['count' => $filteredTotalCount]) }}</span>
                </div>
            @endif
        </section>
    </main>

    {{-- Read-Only Report Export Centered Modal --}}
    @if ($showExportSheet)
        <div
            class="fixed inset-0 z-[90] flex items-center justify-center p-3 sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-label="{{ __('kaskelas.finance.export_title') }}"
            x-data
            @keydown.escape.window="$wire.set('showExportSheet', false)"
        >
            <div
                wire:click="$set('showExportSheet', false)"
                class="kk-modal-backdrop fixed inset-0"
                style="background-color: var(--kk-backdrop);"
            ></div>

            <div class="kk-modal-panel relative z-10 flex max-h-[84dvh] w-full max-w-[360px] sm:max-w-[400px] flex-col overflow-hidden rounded-2xl border border-kk-border bg-kk-card text-kk-text kk-elevated-shadow">

                <div class="flex items-start justify-between gap-2.5 border-b border-kk-border px-4 py-3">
                    <div>
                        <h2 class="text-sm font-bold text-kk-text">{{ __('kaskelas.finance.export_title') }}</h2>
                        <p class="text-xs text-kk-text-secondary">{{ __('kaskelas.finance.export_subtitle') }}</p>
                    </div>
                    <button
                        type="button"
                        wire:click="$set('showExportSheet', false)"
                        class="flex h-8 w-8 items-center justify-center rounded-xl text-kk-text-secondary hover:bg-kk-elevated hover:text-kk-text cursor-pointer"
                        aria-label="{{ __('kaskelas.actions.close') }}"
                    >
                        ✕
                    </button>
                </div>

                <div class="kk-scroll-thin flex-1 space-y-4 overflow-y-auto px-4 py-3.5">
                    <div class="space-y-1.5">
                        <p class="text-xs font-bold text-kk-text-secondary">{{ __('kaskelas.finance.export_step_1') }}</p>
                        <div class="grid grid-cols-2 gap-2">
                            <button
                                type="button"
                                wire:click="$set('exportFormat', 'pdf')"
                                class="min-h-[44px] rounded-xl border px-3 py-2 text-left transition-colors cursor-pointer {{ $exportFormat === 'pdf' ? 'border-kk-accent bg-kk-accent-soft text-kk-accent' : 'border-kk-border bg-kk-bg-secondary text-kk-text' }}"
                            >
                                <p class="text-xs font-bold">PDF (.pdf)</p>
                                <p class="text-[11px] opacity-80">{{ __('kaskelas.finance.export_pdf_desc') }}</p>
                            </button>
                            <button
                                type="button"
                                wire:click="$set('exportFormat', 'xlsx')"
                                class="min-h-[44px] rounded-xl border px-3 py-2 text-left transition-colors cursor-pointer {{ $exportFormat === 'xlsx' ? 'border-kk-accent bg-kk-accent-soft text-kk-accent' : 'border-kk-border bg-kk-bg-secondary text-kk-text' }}"
                            >
                                <p class="text-xs font-bold">Excel (.xlsx)</p>
                                <p class="text-[11px] opacity-80">{{ __('kaskelas.finance.export_xlsx_desc') }}</p>
                            </button>
                        </div>
                    </div>

                    <div class="space-y-2.5">
                        <p class="text-xs font-bold text-kk-text-secondary">{{ __('kaskelas.finance.export_step_2') }}</p>
                        <div class="grid grid-cols-2 gap-1.5 sm:grid-cols-4">
                            @foreach ([
                                'daily' => __('kaskelas.finance.period_daily'),
                                'weekly' => __('kaskelas.finance.period_weekly'),
                                'monthly' => __('kaskelas.finance.period_monthly'),
                                'custom' => __('kaskelas.finance.period_custom'),
                            ] as $pKey => $pLabel)
                                <button
                                    type="button"
                                    wire:click="$set('exportPeriodType', '{{ $pKey }}')"
                                    class="min-h-[36px] rounded-xl border px-2 text-xs font-semibold transition-colors cursor-pointer {{ $exportPeriodType === $pKey ? 'border-kk-accent bg-kk-accent text-kk-accent-contrast' : 'border-kk-border bg-kk-bg-secondary text-kk-text-secondary hover:text-kk-text' }}"
                                >
                                    {{ $pLabel }}
                                </button>
                            @endforeach
                        </div>

                        @if ($exportPeriodType === 'daily')
                            <x-ui.input label="{{ __('kaskelas.finance.date') }}" type="date" wire:model.live="exportDate" />
                        @elseif ($exportPeriodType === 'weekly')
                            <x-ui.input label="{{ __('kaskelas.finance.week_start') }}" type="date" wire:model.live="exportWeekStart" />
                        @elseif ($exportPeriodType === 'monthly')
                            <div class="grid grid-cols-2 gap-2">
                                <x-ui.select label="{{ __('kaskelas.finance.month') }}" wire:model.live="exportMonth">
                                    @for ($mVal = 1; $mVal <= 12; $mVal++)
                                        <option value="{{ $mVal }}">{{ \Carbon\CarbonImmutable::create(2026, $mVal, 1)->translatedFormat('F') }}</option>
                                    @endfor
                                </x-ui.select>
                                <x-ui.select label="{{ __('kaskelas.finance.year') }}" wire:model.live="exportYear">
                                    @for ($y = now()->year + 1; $y >= 2023; $y--)
                                        <option value="{{ $y }}">{{ $y }}</option>
                                    @endfor
                                </x-ui.select>
                            </div>
                        @elseif ($exportPeriodType === 'custom')
                            <div class="grid grid-cols-2 gap-2">
                                <x-ui.input label="{{ __('kaskelas.finance.start_date') }}" type="date" wire:model.live="exportStartDate" />
                                <x-ui.input label="{{ __('kaskelas.finance.end_date') }}" type="date" wire:model.live="exportEndDate" />
                            </div>
                        @endif
                    </div>

                    @if (! $exportPreview['valid'])
                        <x-ui.alert variant="error">{{ $exportPreview['error'] }}</x-ui.alert>
                    @else
                        <div class="rounded-xl border border-kk-border bg-kk-bg-secondary p-3 text-xs space-y-1">
                            <div class="flex items-center justify-between">
                                <span class="text-kk-text-secondary">{{ __('kaskelas.finance.preview_group') }}</span>
                                <span class="font-bold text-kk-text">{{ $group->name }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-kk-text-secondary">{{ __('kaskelas.finance.preview_format') }}</span>
                                <span class="font-bold text-kk-accent uppercase">{{ $exportFormat }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-kk-text-secondary">{{ __('kaskelas.finance.preview_period') }}</span>
                                <span class="font-semibold text-kk-text">{{ $exportPreview['period_label'] }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-kk-text-secondary">{{ __('kaskelas.finance.preview_accessible') }}</span>
                                <span class="font-bold text-kk-text kk-tabular">{{ __('kaskelas.finance.preview_records', ['count' => $exportPreview['accessible_count']]) }}</span>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="grid grid-cols-2 gap-2 border-t border-kk-border bg-kk-bg-secondary/70 px-4 py-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
                    <x-ui.button variant="secondary" wire:click="$set('showExportSheet', false)">
                        {{ __('kaskelas.actions.cancel') }}
                    </x-ui.button>

                    @if ($exportPreview['valid'])
                        <a
                            href="{{ $exportPreview['download_url'] }}"
                            @click="setTimeout(() => $wire.set('showExportSheet', false), 400)"
                            class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-xl bg-kk-accent px-4 py-2.5 text-sm font-semibold text-kk-accent-contrast shadow-xs hover:bg-kk-accent-hover transition-colors"
                        >
                            {{ __('kaskelas.finance.download_format', ['format' => strtoupper($exportFormat)]) }}
                        </a>
                    @else
                        <x-ui.button variant="primary" :disabled="true">
                            {{ __('kaskelas.actions.export') }}
                        </x-ui.button>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
