<div class="min-h-dvh pb-16">
    <x-group-workspace-header
        :group="$group"
        active-tab="transactions"
        :member-count="$memberCount"
    />

    <main class="kk-page-transition mx-auto w-full max-w-lg lg:max-w-4xl space-y-4 px-3 sm:px-4 py-4">
        <section aria-labelledby="transactions-page-title" class="flex items-center gap-3 rounded-2xl border border-kk-accent/20 bg-kk-accent-soft/30 p-4 shadow-xs">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-kk-accent/20 bg-kk-card text-kk-accent">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M7 7h12m0 0-3.5-3.5M19 7l-3.5 3.5M17 17H5m0 0 3.5 3.5M5 17l3.5-3.5" />
                </svg>
            </div>
            <div class="min-w-0">
                <h2 id="transactions-page-title" class="font-display text-xl font-bold leading-tight text-kk-text sm:text-2xl">{{ __('kaskelas.transactions.title') }}</h2>
                <p class="mt-1 text-xs leading-relaxed text-kk-text-secondary">{{ __('kaskelas.transactions.subtitle') }}</p>
            </div>
        </section>

        {{-- Permanently Visible Admin Transaction Recording Form --}}
        @if ($isAdmin && ! $isArchive)
            <section aria-label="{{ __('kaskelas.transactions.form_title') }}" class="rounded-2xl border border-kk-border/70 bg-kk-card p-3.5 sm:p-4 shadow-xs space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-kk-text">{{ __('kaskelas.transactions.form_title') }}</h2>
                        <p class="text-[11px] text-kk-text-secondary">{{ __('kaskelas.transactions.form_subtitle') }}</p>
                    </div>
                    <x-ui.badge variant="admin" size="xs">{{ __('kaskelas.roles.admin') }}</x-ui.badge>
                </div>

                <div class="grid grid-cols-2 gap-1 rounded-xl bg-kk-input p-1" role="group" aria-label="{{ __('kaskelas.transactions.type_aria') }}">
                    <button
                        type="button"
                        wire:click="setTransactionType('income')"
                        class="flex min-h-[38px] items-center justify-center gap-1 rounded-lg px-2 text-xs font-semibold transition-colors cursor-pointer {{ $type === 'income' ? 'bg-kk-accent text-kk-accent-contrast shadow-xs' : 'text-kk-text-secondary hover:text-kk-text' }}"
                    >
                        <span aria-hidden="true">+</span>
                        <span>{{ __('kaskelas.finance.income_label') }}</span>
                    </button>
                    <button
                        type="button"
                        wire:click="setTransactionType('expense')"
                        class="flex min-h-[38px] items-center justify-center gap-1 rounded-lg px-2 text-xs font-semibold transition-colors cursor-pointer {{ $type === 'expense' ? 'bg-kk-expense text-white shadow-xs' : 'text-kk-text-secondary hover:text-kk-text' }}"
                    >
                        <span aria-hidden="true">−</span>
                        <span>{{ __('kaskelas.finance.expense_label') }}</span>
                    </button>
                </div>

                <form wire:submit="saveTransaction" class="space-y-3">
                    <input type="hidden" wire:model="idempotencyKey">

                    <div class="grid grid-cols-1 gap-2.5 lg:grid-cols-2">
                        <label class="block space-y-1">
                            <span class="text-xs font-semibold text-kk-text-secondary">{{ __('kaskelas.transactions.amount_label') }} <span class="text-kk-expense">*</span></span>
                            <div class="flex min-h-[44px] items-center gap-1.5 rounded-xl border bg-kk-input px-3 focus-within:border-kk-accent focus-within:ring-1 focus-within:ring-kk-accent {{ $errors->has('amount') ? 'border-kk-expense' : 'border-kk-border' }}">
                                <span class="font-display text-base font-bold {{ $type === 'income' ? 'text-kk-income' : 'text-kk-expense' }}">Rp</span>
                                <input
                                    type="text"
                                    name="amount"
                                    inputmode="numeric"
                                    wire:model="amount"
                                    placeholder="0"
                                    class="w-full min-w-0 border-0 bg-transparent p-0 font-display text-lg font-bold kk-tabular focus:outline-none focus:ring-0 {{ $type === 'income' ? 'text-kk-income' : 'text-kk-expense' }}"
                                >
                            </div>
                            @if ($errors->has('amount'))
                                <span class="block text-xs font-medium text-kk-expense">{{ $errors->first('amount') }}</span>
                            @endif
                        </label>

                        <x-ui.input
                            label="{{ __('kaskelas.transactions.category') }}"
                            name="category"
                            wire:model="category"
                            placeholder="{{ __('kaskelas.transactions.category_placeholder') }}"
                            :error="$errors->first('category')"
                            :required="true"
                        />
                    </div>

                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                        <x-ui.input
                            label="{{ __('kaskelas.transactions.date_time') }}"
                            name="occurredAt"
                            type="datetime-local"
                            wire:model="occurredAt"
                            :error="$errors->first('occurredAt')"
                            :required="true"
                        />

                        <x-ui.select
                            label="{{ __('kaskelas.transactions.visibility') }}"
                            name="visibility"
                            wire:model="visibility"
                            :error="$errors->first('visibility')"
                            :options="[
                                'public' => __('kaskelas.visibility.all_members'),
                                'admin_only' => __('kaskelas.visibility.admin_only'),
                            ]"
                        />
                    </div>

                    <div class="space-y-1">
                        <label for="tx-description" class="block text-xs font-semibold text-kk-text-secondary">
                            {{ __('kaskelas.transactions.description') }} <span class="text-kk-expense">*</span>
                        </label>
                        <input
                            id="tx-description"
                            name="description"
                            type="text"
                            wire:model="description"
                            placeholder="{{ __('kaskelas.transactions.description_placeholder') }}"
                            class="min-h-[44px] w-full rounded-xl border border-kk-border bg-kk-input px-3 py-2 text-sm text-kk-text placeholder:text-kk-text-muted focus:border-kk-accent focus:outline-none focus:ring-1 focus:ring-kk-accent"
                        >
                        @if ($errors->has('description'))
                            <p class="text-xs font-medium text-kk-expense">{{ $errors->first('description') }}</p>
                        @endif
                    </div>

                    <label class="flex w-full items-center gap-3 rounded-xl border border-dashed border-kk-border bg-kk-input/60 px-3 py-2.5 text-left hover:bg-kk-input transition-colors cursor-pointer">
                        <input
                            id="tx-receipt"
                            type="file"
                            wire:model="receiptFile"
                            class="sr-only"
                            accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf"
                        >
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-kk-accent-soft text-kk-accent">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M1 5.25A2.25 2.25 0 013.25 3h13.5A2.25 2.25 0 0119 5.25v9.5A2.25 2.25 0 0116.75 17H3.25A2.25 2.25 0 011 14.75v-9.5zm1.5 5.81v3.69c0 .414.336.75.75.75h13.5a.75.75 0 00.75-.75v-2.69l-2.22-2.219a.75.75 0 00-1.06 0l-1.91 1.909.47.47a.75.75 0 11-1.06 1.06L6.53 8.091a.75.75 0 00-1.06 0l-2.97 2.97z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-xs font-semibold text-kk-text">
                                {{ $receiptFile ? $receiptFile->getClientOriginalName() : __('kaskelas.transactions.receipt_upload') }}
                            </p>
                            <p class="text-[11px] text-kk-text-secondary">{{ __('kaskelas.transactions.receipt_hint') }}</p>
                        </div>
                    </label>
                    <div wire:loading wire:target="receiptFile" class="text-xs font-medium text-kk-accent">
                        {{ __('kaskelas.transactions.receipt_uploading') }}
                    </div>
                    @if ($errors->has('receiptFile'))
                        <p class="text-xs font-medium text-kk-expense">{{ $errors->first('receiptFile') }}</p>
                    @endif

                    <x-ui.button
                        type="submit"
                        :variant="$type === 'income' ? 'primary' : 'danger'"
                        :full-width="true"
                        wire:loading.attr="disabled"
                        wire:target="saveTransaction,receiptFile"
                    >
                        <span wire:loading.remove wire:target="saveTransaction">
                            {{ $type === 'income' ? __('kaskelas.transactions.save_income') : __('kaskelas.transactions.save_expense') }}
                        </span>
                        <span wire:loading wire:target="saveTransaction">
                            {{ $type === 'income' ? __('kaskelas.transactions.saving_income') : __('kaskelas.transactions.saving_expense') }}
                        </span>
                    </x-ui.button>
                </form>
            </section>
        @elseif ($isArchive)
            <div class="flex items-center justify-between rounded-2xl border border-kk-border/70 bg-kk-card px-4 py-2.5 shadow-xs">
                <span class="text-xs font-medium text-kk-text-secondary">Periode arsip tidak dapat diubah.</span>
                <x-ui.badge variant="neutral" size="sm">Arsip</x-ui.badge>
            </div>
        @endif

        {{-- Balanced Full-Width Search & Filters + Unified Transaction List (merged with receipts) --}}
        <section class="overflow-hidden rounded-2xl border border-kk-border/70 bg-kk-card shadow-xs">
            <div class="space-y-3 border-b border-kk-border/50 px-3.5 sm:px-4 pt-3.5 pb-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-sm font-semibold text-kk-text">{{ __('kaskelas.transactions.tab_list') }}</h2>
                    <span class="text-[11px] font-medium text-kk-text-secondary kk-tabular">{{ __('kaskelas.transactions.records_count', ['count' => $transactions->total()]) }}</span>
                </div>

                {{-- Balanced Full-Width Search Bar --}}
                <div class="flex min-h-[42px] w-full items-center gap-2 rounded-xl border border-kk-border bg-kk-input px-3 focus-within:border-kk-accent focus-within:ring-1 focus-within:ring-kk-accent">
                    <svg class="h-4 w-4 shrink-0 text-kk-text-muted" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd" />
                    </svg>
                    <input
                        type="search"
                        wire:model.live.debounce.250ms="search"
                        aria-label="{{ __('kaskelas.transactions.search_aria') }}"
                        placeholder="{{ __('kaskelas.transactions.search_placeholder') }}"
                        class="w-full min-w-0 border-0 bg-transparent py-2 text-sm text-kk-text placeholder:text-kk-text-muted focus:outline-none focus:ring-0"
                    >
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

            @if ($transactions->isEmpty())
                <div class="p-4">
                    <x-ui.empty-state
                        title="{{ __('kaskelas.transactions.empty_title') }}"
                        description="{{ $isAdmin ? __('kaskelas.transactions.empty_desc_admin') : __('kaskelas.transactions.empty_desc_member') }}"
                    />
                </div>
            @else
                <div class="divide-y divide-kk-border/50">
                    @foreach ($transactions as $tx)
                        <div wire:key="tx-row-{{ $tx->id }}" class="flex items-start gap-3 p-3.5">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full {{ $tx->isIncome() ? 'bg-kk-income-soft text-kk-income' : 'bg-kk-expense-soft text-kk-expense' }}" aria-hidden="true">
                                <span class="text-base font-bold leading-none">{{ $tx->isIncome() ? '+' : '−' }}</span>
                            </div>

                            <div class="min-w-0 flex-1 space-y-1">
                                <div class="flex items-start justify-between gap-2">
                                    <h3 class="truncate text-sm font-semibold text-kk-text">{{ $tx->description }}</h3>
                                    <span class="shrink-0 text-sm font-semibold kk-tabular {{ $tx->isIncome() ? 'text-kk-income' : 'text-kk-expense' }}">
                                        {{ $tx->isIncome() ? '+' : '-' }}{{ $tx->formattedAmount() }}
                                    </span>
                                </div>

                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-kk-text-secondary">
                                    <span>{{ $tx->occurred_at->translatedFormat('d M Y, H.i') }}</span>
                                    <span>• {{ $tx->category }}</span>
                                    @if ($tx->visibility === 'admin_only')
                                        <span class="font-medium text-kk-warning">{{ __('kaskelas.finance.admin_only_tag') }}</span>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                                    <p class="text-xs text-kk-text-secondary">{{ __('kaskelas.finance.recorded_by', ['name' => $tx->recorder?->name ?? __('kaskelas.roles.admin')]) }}</p>

                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @if ($tx->isReversed())
                                            <x-ui.badge variant="neutral" size="xs">{{ __('kaskelas.transactions.reversed_badge') }}</x-ui.badge>
                                        @elseif ($tx->isReversalEntry())
                                            <x-ui.badge variant="info" size="xs">{{ __('kaskelas.transactions.correction_badge') }}</x-ui.badge>
                                        @endif

                                        <button
                                            type="button"
                                            wire:click="openTransactionDetail({{ $tx->id }})"
                                            class="rounded-lg border border-kk-border bg-kk-input px-2 py-1 text-[11px] font-semibold text-kk-text-secondary hover:border-kk-accent/50 hover:text-kk-text cursor-pointer"
                                        >
                                            {{ __('kaskelas.actions.detail') }}
                                        </button>

                                        @if ($tx->hasReceipt())
                                            <a
                                                href="{{ $tx->receiptUrl() }}"
                                                target="_blank"
                                                rel="noopener"
                                                class="kk-interactive rounded-lg border border-kk-accent/35 bg-kk-accent-soft px-2 py-1 text-[11px] font-semibold text-kk-accent hover:bg-kk-accent/20"
                                            >
                                                {{ __('kaskelas.transactions.view_receipt') }}
                                            </a>
                                        @else
                                            <span class="rounded-lg border border-kk-border/60 bg-kk-bg-secondary px-2 py-1 text-[11px] font-medium text-kk-text-muted">
                                                {{ __('kaskelas.transactions.no_receipt') }}
                                            </span>
                                        @endif

                                        @if ($isAdmin && ! $tx->isReversed() && ! $tx->isReversalEntry())
                                            <button
                                                type="button"
                                                wire:click="openReversalModal({{ $tx->id }})"
                                                class="rounded-lg border border-kk-border bg-kk-input px-2 py-1 text-[11px] font-semibold text-kk-text-secondary hover:border-kk-expense/50 hover:text-kk-expense cursor-pointer"
                                            >
                                                {{ __('kaskelas.transactions.correct') }}
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($transactions->hasPages())
                    <div class="border-t border-kk-border/50 px-4 py-3">
                        {{ $transactions->links() }}
                    </div>
                @endif
            @endif
        </section>
    </main>

    {{-- Reversal / Correction Centered Modal (Admin Only) --}}
    @if ($isAdmin && $reversingTx)
        <div
            class="fixed inset-0 z-[90] flex items-center justify-center p-3 sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-label="{{ __('kaskelas.transactions.reversal_title') }}"
            x-data
            @keydown.escape.window="$wire.set('reversingTransactionId', null)"
        >
            <div wire:click="$set('reversingTransactionId', null)" class="kk-modal-backdrop fixed inset-0" style="background-color: var(--kk-backdrop);"></div>

            <form
                wire:submit="confirmReversal"
                class="kk-modal-panel relative z-10 flex max-h-[82dvh] w-full max-w-[350px] sm:max-w-[390px] flex-col overflow-hidden rounded-2xl border border-kk-border bg-kk-card text-kk-text kk-elevated-shadow"
            >
                <div class="border-b border-kk-border px-4 py-3">
                    <h2 class="text-sm font-bold text-kk-text">{{ __('kaskelas.transactions.reversal_title') }}</h2>
                    <p class="mt-0.5 text-xs text-kk-text-secondary">{{ __('kaskelas.transactions.reversal_subtitle') }}</p>
                </div>

                <div class="space-y-3 px-4 py-3.5">
                    <div class="rounded-xl border border-kk-border bg-kk-bg-secondary p-3 text-xs space-y-1">
                        <p class="font-bold text-kk-text">{{ $reversingTx->description }}</p>
                        <p class="kk-tabular font-semibold {{ $reversingTx->isIncome() ? 'text-kk-income' : 'text-kk-expense' }}">
                            {{ $reversingTx->isIncome() ? '+' : '-' }}{{ $reversingTx->formattedAmount() }}
                        </p>
                    </div>

                    <x-ui.input
                        label="{{ __('kaskelas.transactions.reversal_reason') }}"
                        name="reversalReason"
                        wire:model="reversalReason"
                        placeholder="{{ __('kaskelas.transactions.reversal_reason_placeholder') }}"
                        :error="$errors->first('reversalReason')"
                        :required="true"
                    />

                    <x-ui.input
                        label="{{ __('kaskelas.transactions.correction_amount') }}"
                        name="correctionAmount"
                        wire:model="correctionAmount"
                        inputmode="numeric"
                        prefix="Rp"
                        placeholder="{{ __('kaskelas.transactions.correction_placeholder') }}"
                        hint="{{ __('kaskelas.transactions.correction_hint') }}"
                    />
                </div>

                <div class="grid grid-cols-2 gap-2 border-t border-kk-border bg-kk-bg-secondary/70 px-4 py-3">
                    <x-ui.button variant="secondary" wire:click="$set('reversingTransactionId', null)">
                        {{ __('kaskelas.actions.cancel') }}
                    </x-ui.button>
                    <x-ui.button type="submit" variant="danger">
                        {{ __('kaskelas.transactions.confirm_correction') }}
                    </x-ui.button>
                </div>
            </form>
        </div>
    @endif

    {{-- Transaction Detail & Receipt Preview Centered Modal --}}
    @if ($detailTx)
        <div
            class="fixed inset-0 z-[90] flex items-center justify-center p-3 sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-label="{{ __('kaskelas.transactions.detail_title', ['id' => $detailTx->id]) }}"
            x-data
            @keydown.escape.window="$wire.closeTransactionDetail()"
        >
            <div wire:click="closeTransactionDetail" class="kk-modal-backdrop fixed inset-0" style="background-color: var(--kk-backdrop);"></div>

            <div class="kk-modal-panel relative z-10 flex max-h-[82dvh] w-full max-w-[350px] sm:max-w-[400px] flex-col overflow-hidden rounded-2xl border border-kk-border bg-kk-card text-kk-text kk-elevated-shadow">
                <div class="flex items-start justify-between gap-2.5 border-b border-kk-border px-4 py-3">
                    <div>
                        <h2 class="text-sm font-bold text-kk-text">{{ __('kaskelas.transactions.detail_title', ['id' => $detailTx->id]) }}</h2>
                        <p class="text-xs text-kk-text-secondary">{{ $detailTx->occurred_at->translatedFormat('l, d F Y · H.i') }}</p>
                    </div>
                    <button type="button" wire:click="closeTransactionDetail" class="flex h-8 w-8 items-center justify-center rounded-xl text-kk-text-secondary hover:bg-kk-elevated cursor-pointer" aria-label="{{ __('kaskelas.actions.close') }}">✕</button>
                </div>

                <div class="kk-scroll-thin flex-1 space-y-3 overflow-y-auto px-4 py-3.5">
                    <div class="rounded-xl border border-kk-border bg-kk-bg-secondary p-3.5 space-y-1.5">
                        <p class="text-xs text-kk-text-secondary">{{ $detailTx->isIncome() ? __('kaskelas.transactions.type_income_label') : __('kaskelas.transactions.type_expense_label') }} • {{ $detailTx->category }}</p>
                        <p class="font-display text-2xl font-bold kk-tabular {{ $detailTx->isIncome() ? 'text-kk-income' : 'text-kk-expense' }}">
                            {{ $detailTx->isIncome() ? '+' : '-' }}{{ $detailTx->formattedAmount() }}
                        </p>
                        <p class="text-sm font-medium text-kk-text">{{ $detailTx->description }}</p>
                    </div>

                    <div class="divide-y divide-kk-border/50 rounded-xl border border-kk-border bg-kk-bg-secondary/60 text-xs">
                        <div class="flex items-center justify-between px-3.5 py-2.5">
                            <span class="text-kk-text-secondary">{{ __('kaskelas.transactions.date_time') }}</span>
                            <span class="font-semibold text-kk-text">{{ $detailTx->recorder?->name ?? __('kaskelas.roles.admin') }}</span>
                        </div>
                        <div class="flex items-center justify-between px-3.5 py-2.5">
                            <span class="text-kk-text-secondary">{{ __('kaskelas.transactions.visibility') }}</span>
                            <span class="font-semibold text-kk-text">{{ $detailTx->visibility === 'admin_only' ? __('kaskelas.visibility.admin_only') : __('kaskelas.visibility.all_members') }}</span>
                        </div>
                        <div class="flex items-center justify-between px-3.5 py-2.5">
                            <span class="text-kk-text-secondary">{{ __('kaskelas.transactions.status_label') }}</span>
                            <span class="font-semibold text-kk-text">
                                @if ($detailTx->isReversed())
                                    {{ __('kaskelas.transactions.status_reversed_by', ['name' => $detailTx->reversedByUser?->name ?? __('kaskelas.roles.admin')]) }}
                                @elseif ($detailTx->isReversalEntry())
                                    {{ __('kaskelas.transactions.status_correction_of', ['id' => $detailTx->reverses_transaction_id]) }}
                                @else
                                    {{ __('kaskelas.transactions.status_posted') }}
                                @endif
                            </span>
                        </div>
                    </div>

                    @if ($detailTx->hasReceipt())
                        <div class="space-y-2 rounded-xl border border-kk-border bg-kk-bg-secondary p-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-kk-text">{{ __('kaskelas.transactions.digital_receipt') }}</span>
                                <a href="{{ $detailTx->receiptUrl() }}" target="_blank" rel="noopener" class="text-xs font-semibold text-kk-accent hover:underline">
                                    {{ __('kaskelas.transactions.open_original_file') }}
                                </a>
                            </div>
                            @if ($detailTx->receipt_mime_type && str_starts_with($detailTx->receipt_mime_type, 'image/'))
                                <img src="{{ $detailTx->receiptUrl() }}" alt="{{ $detailTx->description }}" class="max-h-60 w-full rounded-lg border border-kk-border object-contain bg-kk-bg">
                            @else
                                <p class="text-xs text-kk-text-secondary">{{ $detailTx->receipt_original_name ?? __('kaskelas.transactions.pdf_receipt_fallback') }}</p>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="border-t border-kk-border bg-kk-bg-secondary/70 px-4 py-3">
                    <x-ui.button variant="secondary" :full-width="true" wire:click="closeTransactionDetail">{{ __('kaskelas.actions.close_detail') }}</x-ui.button>
                </div>
            </div>
        </div>
    @endif
</div>
