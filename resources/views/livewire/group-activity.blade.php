<div class="min-h-dvh pb-16">
    <x-group-workspace-header
        :group="$group"
        active-tab="activity"
        :member-count="$memberCount"
    />

    <main class="kk-page-transition mx-auto w-full max-w-lg lg:max-w-4xl space-y-3.5 px-3.5 sm:px-4 py-4">
        <section aria-labelledby="activity-page-title" class="flex items-center gap-3 rounded-2xl border border-kk-accent/20 bg-kk-accent-soft/30 p-4 shadow-xs">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-kk-accent/20 bg-kk-card text-kk-accent">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 18V6m0 12h16M8 14l3-3 3 2 5-6" />
                </svg>
            </div>
            <div class="min-w-0">
                <h2 id="activity-page-title" class="font-display text-xl font-bold leading-tight text-kk-text sm:text-2xl">{{ __('kaskelas.activity.title') }}</h2>
                <p class="mt-1 text-xs leading-relaxed text-kk-text-secondary">{{ __('kaskelas.activity.subtitle') }}</p>
            </div>
        </section>

        {{-- Workspace-style activity tabs --}}
        <div class="border-b border-kk-border/70" role="tablist" aria-label="{{ __('kaskelas.activity.title') }}">
            <div class="grid grid-cols-3 gap-1 px-1">
            @foreach ([
                'cash' => 'Kas Kelas',
                'transaction' => __('kaskelas.activity.filter_transaction'),
                'community' => 'Komunitas',
            ] as $key => $label)
                <button
                    type="button"
                    wire:click="setFilterType('{{ $key }}')"
                    class="flex min-w-0 items-center justify-center border-b-2 px-1.5 py-2.5 text-center text-[11px] font-semibold leading-tight transition-colors cursor-pointer sm:px-2 sm:text-xs {{ $filterType === $key ? 'border-kk-accent text-kk-accent' : 'border-transparent text-kk-text-secondary hover:text-kk-text' }}"
                >
                    {{ $label }}
                </button>
            @endforeach
            </div>
        </div>

        {{-- DB Search, User Filter, Date Filter & Sort Controls --}}
        <section aria-label="{{ __('kaskelas.actions.search') }}" class="rounded-2xl border border-kk-border/70 bg-kk-card p-3 shadow-xs space-y-2.5">
            <div class="grid grid-cols-1 gap-2 sm:grid-cols-12">
                <div class="sm:col-span-5">
                    <div class="flex min-h-[40px] items-center gap-2 rounded-xl border border-kk-border bg-kk-input px-3 focus-within:border-kk-accent">
                        <svg class="h-4 w-4 shrink-0 text-kk-text-muted" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd" />
                        </svg>
                        <input
                            type="search"
                            wire:model.live.debounce.250ms="search"
                            aria-label="{{ __('kaskelas.activity.search_ph') }}"
                            placeholder="{{ __('kaskelas.activity.search_ph') }}"
                            class="w-full min-w-0 border-0 bg-transparent py-1.5 text-xs text-kk-text placeholder:text-kk-text-muted focus:outline-none focus:ring-0"
                        >
                    </div>
                </div>

                <div class="sm:col-span-3">
                    <select
                        wire:model.live="filterUserId"
                        aria-label="{{ __('kaskelas.activity.all_users') }}"
                        class="min-h-[40px] w-full rounded-xl border border-kk-border bg-kk-input px-2.5 py-1.5 text-xs text-kk-text focus:border-kk-accent focus:outline-none"
                    >
                        <option value="">{{ __('kaskelas.activity.all_users') }}</option>
                        @foreach ($actorOptions as $uid => $uName)
                            <option value="{{ $uid }}">{{ $uName }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <input
                        type="date"
                        wire:model.live="filterDate"
                        aria-label="{{ __('kaskelas.finance.date') }}"
                        class="min-h-[40px] w-full rounded-xl border border-kk-border bg-kk-input px-2.5 py-1.5 text-xs text-kk-text kk-tabular focus:border-kk-accent focus:outline-none"
                    >
                </div>

                <div class="sm:col-span-2">
                    <button
                        type="button"
                        wire:click="toggleSortDirection"
                        class="flex min-h-[40px] w-full items-center justify-center gap-1 rounded-xl border border-kk-border bg-kk-bg-secondary px-2.5 text-xs font-semibold text-kk-text hover:bg-kk-elevated transition-colors cursor-pointer"
                    >
                        <span>{{ $sortDirection === 'desc' ? __('kaskelas.activity.sort_newest') : __('kaskelas.activity.sort_oldest') }}</span>
                    </button>
                </div>
            </div>

            @if ($hasActiveFilters)
                <div class="flex items-center justify-between text-[11px] text-kk-text-secondary">
                    <span>{{ __('kaskelas.activity.filtered_count', ['count' => $logs->total()]) }}</span>
                    <button type="button" wire:click="resetFilters" class="font-semibold text-kk-accent hover:underline cursor-pointer">
                        {{ __('kaskelas.activity.reset_filter') }}
                    </button>
                </div>
            @endif
        </section>

        {{-- Immutable Activity Timeline Container --}}
        <section aria-label="{{ __('kaskelas.activity.timeline_title') }}" class="overflow-hidden rounded-2xl border border-kk-border/70 bg-kk-card shadow-xs">
            <div class="flex justify-end border-b border-kk-border/50 px-4 py-3">
                <span class="text-xs text-kk-text-secondary kk-tabular">{{ __('kaskelas.transactions.records_count', ['count' => $logs->total()]) }}</span>
            </div>

            @if ($logs->isEmpty())
                <div class="p-4">
                    <x-ui.empty-state
                        title="{{ $hasActiveFilters ? __('kaskelas.activity.empty_filtered_title') : __('kaskelas.activity.empty_title') }}"
                        description="{{ $hasActiveFilters ? __('kaskelas.activity.empty_filtered_desc') : __('kaskelas.activity.empty_desc') }}"
                    >
                        @if ($hasActiveFilters)
                            <x-slot:action>
                                <x-ui.button size="sm" variant="secondary" wire:click="resetFilters">{{ __('kaskelas.activity.reset_filter') }}</x-ui.button>
                            </x-slot:action>
                        @endif
                    </x-ui.empty-state>
                </div>
            @else
                <div class="divide-y divide-kk-border/50">
                    @foreach ($logs as $log)
                        @php
                            $meta = $log->metadata ?? [];
                            $isReversal = $log->action === 'transaction.reversed';
                            $isRestricted = $log->visibility === 'admin_only';
                            $actorName = $log->actor?->name ?? __('kaskelas.community.anon_author');
                            $effectiveRole = $log->actor_role
                                ?? ($log->actor_id && in_array((int) $log->actor_id, $adminIds, true) ? 'admin' : 'member');
                            $roleLabel = match ($effectiveRole) {
                                'admin' => __('kaskelas.roles.admin'),
                                'member' => __('kaskelas.roles.member'),
                                'anonymous' => __('kaskelas.roles.anonymous'),
                                default => __('kaskelas.roles.system'),
                            };

                            $badgeMeta = match (true) {
                                $isReversal => [__('kaskelas.activity.badge_correction'), 'expense'],
                                str_starts_with($log->action, 'transaction.') => [__('kaskelas.activity.badge_tx'), 'income'],
                                str_starts_with($log->action, 'poll.') => [__('kaskelas.activity.badge_poll'), 'info'],
                                str_starts_with($log->action, 'suggestion.') => [__('kaskelas.activity.badge_suggestion'), 'accent'],
                                str_starts_with($log->action, 'budget.') => [__('kaskelas.activity.badge_budget'), 'warning'],
                                str_starts_with($log->action, 'member.') || str_starts_with($log->action, 'invitation.') => [__('kaskelas.activity.badge_member'), 'neutral'],
                                default => [__('kaskelas.activity.badge_group'), 'neutral'],
                            };
                            [$badgeLabel, $badgeVariant] = $badgeMeta;

                            $hasAmountDiff = $isReversal && (isset($meta['original_amount_idr']) || isset($meta['correction_amount_idr']));
                            $hasStatusDiff = isset($meta['before_status']) && isset($meta['after_status']);
                            $hasGroupDiff = (isset($meta['old_name']) && isset($meta['new_name']) && $meta['old_name'] !== $meta['new_name'])
                                || (isset($meta['old_visibility']) && isset($meta['new_visibility']) && $meta['old_visibility'] !== $meta['new_visibility']);
                            $hasBudgetDiff = isset($meta['old_target_amount_idr']) && isset($meta['target_amount_idr']) && (int) $meta['old_target_amount_idr'] !== (int) $meta['target_amount_idr'];
                        @endphp

                        <div wire:key="activity-log-{{ $log->id }}" class="flex items-start gap-3 p-4">
                            <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full {{ $isReversal ? 'bg-kk-expense-soft text-kk-expense' : ($isRestricted ? 'bg-kk-warning-soft text-kk-warning' : 'bg-kk-accent-soft text-kk-accent') }}" aria-hidden="true">
                                <span class="text-xs font-bold">
                                    @if ($isReversal)
                                        ⇄
                                    @elseif ($isRestricted)
                                        🔒
                                    @elseif (str_starts_with($log->action, 'poll.'))
                                        ✓
                                    @else
                                        ●
                                    @endif
                                </span>
                            </div>

                            <div class="min-w-0 flex-1 space-y-1.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <x-ui.badge :variant="$badgeVariant" size="xs">{{ $badgeLabel }}</x-ui.badge>
                                        @if ($isRestricted)
                                            <x-ui.badge variant="warning" size="xs">{{ __('kaskelas.visibility.admin_only') }}</x-ui.badge>
                                        @endif
                                    </div>
                                    <span class="text-[11px] text-kk-text-secondary kk-tabular">
                                        {{ $log->created_at?->translatedFormat('d M Y, H.i') }}
                                    </span>
                                </div>

                                <h3 class="text-sm font-semibold text-kk-text">{{ $log->summary }}</h3>

                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-xs text-kk-text-secondary">
                                        {{ __('kaskelas.activity.by_actor', ['name' => $actorName, 'role' => $roleLabel]) }}
                                        · {{ $isRestricted ? __('kaskelas.activity.private_note') : __('kaskelas.activity.public_note') }}
                                    </p>

                                    <button
                                        type="button"
                                        wire:click="openLogDetail({{ $log->id }})"
                                        class="text-[11px] font-semibold text-kk-accent hover:underline cursor-pointer"
                                    >
                                        {{ __('kaskelas.actions.detail') }}
                                    </button>
                                </div>

                                @if ($hasAmountDiff || $hasStatusDiff || $hasGroupDiff || $hasBudgetDiff)
                                    <div class="mt-1 space-y-1 rounded-xl border border-kk-border/60 bg-kk-bg-secondary p-2.5 text-xs">
                                        @if ($hasAmountDiff)
                                            @if (isset($meta['original_amount_idr']))
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="text-[11px] text-kk-text-secondary">{{ __('kaskelas.activity.prev_amount') }}</span>
                                                    <span class="font-mono text-kk-text-secondary line-through kk-tabular">
                                                        {{ \App\Services\FinanceLedgerService::formatIdr((int) $meta['original_amount_idr']) }}
                                                    </span>
                                                </div>
                                            @endif
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-[11px] font-medium text-kk-accent">{{ __('kaskelas.activity.new_amount') }}</span>
                                                <span class="font-mono font-semibold text-kk-expense kk-tabular">
                                                    {{ ! empty($meta['correction_amount_idr']) ? \App\Services\FinanceLedgerService::formatIdr((int) $meta['correction_amount_idr']) : __('kaskelas.activity.cancelled_zero') }}
                                                </span>
                                            </div>
                                            @if (! empty($meta['reason']))
                                                <p class="border-t border-kk-border/40 pt-1 text-[11px] text-kk-text-secondary">
                                                    {{ __('kaskelas.activity.reason_prefix', ['reason' => $meta['reason']]) }}
                                                </p>
                                            @endif
                                        @elseif ($hasStatusDiff)
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-[11px] text-kk-text-secondary">{{ __('kaskelas.activity.prev_status') }}</span>
                                                <span class="font-mono text-kk-text-secondary line-through">{{ $meta['before_status'] }}</span>
                                            </div>
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-[11px] font-medium text-kk-accent">{{ __('kaskelas.activity.new_status') }}</span>
                                                <span class="font-mono font-semibold text-kk-income">{{ $meta['after_status'] }}</span>
                                            </div>
                                        @elseif ($hasBudgetDiff)
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-[11px] text-kk-text-secondary">{{ __('kaskelas.activity.prev_target') }}</span>
                                                <span class="font-mono text-kk-text-secondary line-through kk-tabular">{{ \App\Services\FinanceLedgerService::formatIdr((int) $meta['old_target_amount_idr']) }}</span>
                                            </div>
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-[11px] font-medium text-kk-accent">{{ __('kaskelas.activity.new_target') }}</span>
                                                <span class="font-mono font-semibold text-kk-income kk-tabular">{{ \App\Services\FinanceLedgerService::formatIdr((int) $meta['target_amount_idr']) }}</span>
                                            </div>
                                        @elseif ($hasGroupDiff)
                                            @if (isset($meta['old_name'], $meta['new_name']) && $meta['old_name'] !== $meta['new_name'])
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="text-[11px] text-kk-text-secondary">{{ __('kaskelas.home.group_name') }}</span>
                                                    <span class="text-[11px] text-kk-text"><span class="line-through text-kk-text-muted">{{ $meta['old_name'] }}</span> → <strong>{{ $meta['new_name'] }}</strong></span>
                                                </div>
                                            @endif
                                            @if (isset($meta['old_visibility'], $meta['new_visibility']) && $meta['old_visibility'] !== $meta['new_visibility'])
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="text-[11px] text-kk-text-secondary">{{ __('kaskelas.home.balance_privacy') }}</span>
                                                    <span class="text-[11px] text-kk-text"><span class="line-through text-kk-text-muted">{{ $meta['old_visibility'] }}</span> → <strong>{{ $meta['new_visibility'] }}</strong></span>
                                                </div>
                                            @endif
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($logs->hasPages())
                    <div class="border-t border-kk-border/50 px-4 py-3">
                        {{ $logs->links() }}
                    </div>
                @endif
            @endif
        </section>
    </main>

    {{-- Activity Detail Modal --}}
    @if ($detailLog)
        @php
            $dMeta = $detailLog->metadata ?? [];
            $dActor = $detailLog->actor?->name ?? __('kaskelas.community.anon_author');
            $dRole = $detailLog->actor_role
                ?? ($detailLog->actor_id && in_array((int) $detailLog->actor_id, $adminIds, true) ? 'admin' : 'member');
        @endphp
        <div
            class="fixed inset-0 z-[90] flex items-center justify-center p-3 sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-label="{{ __('kaskelas.activity.detail_title', ['id' => $detailLog->id]) }}"
            x-data
            @keydown.escape.window="$wire.closeLogDetail()"
        >
            <div wire:click="closeLogDetail" class="kk-modal-backdrop fixed inset-0" style="background-color: var(--kk-backdrop);"></div>

            <div class="kk-modal-panel relative z-10 flex max-h-[82dvh] w-full max-w-[350px] sm:max-w-[390px] flex-col overflow-hidden rounded-2xl border border-kk-border bg-kk-card text-kk-text kk-elevated-shadow">
                <div class="flex items-start justify-between gap-2.5 border-b border-kk-border px-4 py-3">
                    <div>
                        <h2 class="text-sm font-bold text-kk-text">{{ __('kaskelas.activity.detail_title', ['id' => $detailLog->id]) }}</h2>
                        <p class="text-xs text-kk-text-secondary">{{ $detailLog->created_at?->translatedFormat('l, d F Y · H.i') }}</p>
                    </div>
                    <button type="button" wire:click="closeLogDetail" class="flex h-8 w-8 items-center justify-center rounded-xl text-kk-text-secondary hover:bg-kk-elevated cursor-pointer" aria-label="{{ __('kaskelas.actions.close') }}">✕</button>
                </div>

                <div class="kk-scroll-thin flex-1 space-y-3 overflow-y-auto px-4 py-3.5 text-xs">
                    <div class="rounded-xl border border-kk-border bg-kk-bg-secondary p-3 space-y-1">
                        <p class="text-[11px] font-semibold text-kk-accent">{{ $detailLog->action }}</p>
                        <p class="text-sm font-semibold text-kk-text">{{ $detailLog->summary }}</p>
                    </div>

                    <div class="divide-y divide-kk-border/50 rounded-xl border border-kk-border bg-kk-bg-secondary/60">
                        <div class="flex items-center justify-between px-3.5 py-2.5">
                            <span class="text-kk-text-secondary">{{ __('kaskelas.activity.actor') }}</span>
                            <span class="font-semibold text-kk-text">{{ $dActor }} ({{ $dRole }})</span>
                        </div>
                        <div class="flex items-center justify-between px-3.5 py-2.5">
                            <span class="text-kk-text-secondary">{{ __('kaskelas.transactions.visibility') }}</span>
                            <span class="font-semibold text-kk-text">{{ $detailLog->visibility === 'admin_only' ? __('kaskelas.visibility.admin_only') : __('kaskelas.visibility.public') }}</span>
                        </div>
                        @if ($detailLog->target_type)
                            <div class="flex items-center justify-between px-3.5 py-2.5">
                                <span class="text-kk-text-secondary">{{ __('kaskelas.activity.related_object') }}</span>
                                <span class="font-mono text-kk-text">{{ $detailLog->target_type }} #{{ $detailLog->target_id }}</span>
                            </div>
                        @endif
                    </div>

                    @if (! empty($dMeta))
                        <div class="space-y-1.5 rounded-xl border border-kk-border bg-kk-bg-secondary p-3">
                            <p class="font-semibold text-kk-text">{{ __('kaskelas.activity.metadata_heading') }}</p>
                            <div class="space-y-1">
                                @foreach ($dMeta as $mKey => $mVal)
                                    <div class="flex items-start justify-between gap-3">
                                        <span class="font-mono text-[11px] text-kk-text-secondary">{{ $mKey }}</span>
                                        <span class="text-right font-mono text-[11px] text-kk-text break-all">{{ is_scalar($mVal) || $mVal === null ? (string) ($mVal ?? '-') : json_encode($mVal) }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <div class="border-t border-kk-border bg-kk-bg-secondary/70 px-4 py-3">
                    <x-ui.button variant="secondary" :full-width="true" wire:click="closeLogDetail">{{ __('kaskelas.actions.close_detail') }}</x-ui.button>
                </div>
            </div>
        </div>
    @endif
</div>
