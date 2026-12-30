<div class="min-h-dvh pb-16">
    <x-group-workspace-header
        :group="$group"
        active-tab=""
        :member-count="$memberCount"
    />

    <main class="kk-page-transition mx-auto w-full max-w-lg lg:max-w-4xl space-y-4 px-3.5 sm:px-4 py-4">
        {{-- Navigation to Group Features --}}
        <section aria-label="{{ __('kaskelas.overview.quick_nav') }}" class="space-y-2.5">
            <h3 class="px-1 text-xs font-bold uppercase tracking-wide text-kk-text-muted">
                {{ __('kaskelas.overview.quick_nav') }}
            </h3>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                <a href="{{ route('groups.chat', ['group' => $group->id]) }}" class="kk-interactive flex items-center gap-3 rounded-2xl border border-kk-border/70 bg-kk-card p-3.5 hover:border-kk-accent/60 shadow-xs">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-kk-accent-soft text-kk-accent" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8m-8 4h5m8-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-kk-text">{{ __('kaskelas.tabs.chat') }}</p>
                        <p class="truncate text-xs text-kk-text-secondary">{{ __('kaskelas.overview.nav_chat_desc') }}</p>
                    </div>
                </a>

                <a href="{{ route('groups.finance', ['group' => $group->id]) }}" class="kk-interactive flex items-center gap-3 rounded-2xl border border-kk-border/70 bg-kk-card p-3.5 hover:border-kk-accent/60 shadow-xs">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-kk-income-soft text-kk-income" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18M9 17V9m4 8V5m4 12v-4"/></svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-kk-text">{{ __('kaskelas.tabs.finance') }}</p>
                        <p class="truncate text-xs text-kk-text-secondary">{{ __('kaskelas.overview.nav_finance_desc') }}</p>
                    </div>
                </a>

                <a href="{{ route('groups.class-cash', ['group' => $group->id]) }}" class="kk-interactive flex items-center gap-3 rounded-2xl border border-kk-border/70 bg-kk-card p-3.5 hover:border-kk-accent/60 shadow-xs">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-kk-income-soft text-kk-income" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5h16v14H4zM8 9h8M8 13h3m-3 3h8"/></svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-kk-text">{{ __('kaskelas.tabs.class_cash') }}</p>
                        <p class="truncate text-xs text-kk-text-secondary">{{ __('kaskelas.overview.nav_class_cash_desc') }}</p>
                    </div>
                </a>

                <a href="{{ route('groups.transactions', ['group' => $group->id]) }}" class="kk-interactive flex items-center gap-3 rounded-2xl border border-kk-border/70 bg-kk-card p-3.5 hover:border-kk-accent/60 shadow-xs">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-kk-info-soft text-kk-info" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2"/></svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-kk-text">{{ __('kaskelas.tabs.transactions') }}</p>
                        <p class="truncate text-xs text-kk-text-secondary">{{ __('kaskelas.overview.nav_transactions_desc') }}</p>
                    </div>
                </a>

                <a href="{{ route('groups.community', ['group' => $group->id]) }}" class="kk-interactive flex items-center gap-3 rounded-2xl border border-kk-border/70 bg-kk-card p-3.5 hover:border-kk-accent/60 shadow-xs">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-kk-warning-soft text-kk-warning" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-kk-text">{{ __('kaskelas.tabs.community') }}</p>
                        <p class="truncate text-xs text-kk-text-secondary">{{ __('kaskelas.overview.nav_community_desc') }}</p>
                    </div>
                </a>

                <a href="{{ route('groups.activity', ['group' => $group->id]) }}" class="kk-interactive flex items-center gap-3 rounded-2xl border border-kk-border/70 bg-kk-card p-3.5 hover:border-kk-accent/60 shadow-xs">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-kk-bg-secondary text-kk-text-secondary" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-kk-text">{{ __('kaskelas.tabs.activity') }}</p>
                        <p class="truncate text-xs text-kk-text-secondary">{{ __('kaskelas.overview.nav_activity_desc') }}</p>
                    </div>
                </a>

            </div>
        </section>
    </main>
</div>
