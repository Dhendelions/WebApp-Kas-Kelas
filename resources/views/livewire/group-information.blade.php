<div class="min-h-dvh pb-16">
    <x-group-workspace-header
        :group="$group"
        active-tab=""
        :member-count="$memberCount"
    />

    <main class="kk-page-transition mx-auto w-full max-w-lg space-y-4 px-3.5 py-4 sm:px-4 lg:max-w-4xl">
        <section aria-labelledby="group-information-heading" class="rounded-2xl border border-kk-border/70 bg-kk-card p-4 shadow-xs sm:p-5">
            <div class="flex items-start gap-3">
                <x-ui.avatar :name="$group->name" :src="$group->avatarUrl()" size="lg" class="shrink-0" />
                <div class="min-w-0 flex-1">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-kk-accent">{{ __('kaskelas.overview.badge') }}</p>
                    <h2 id="group-information-heading" class="mt-1 break-words font-display text-lg font-bold leading-tight text-kk-text sm:text-xl">
                        {{ $group->name }}
                    </h2>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        @if ($isCreator)
                            <x-ui.badge variant="accent" size="xs">Pemilik Grup</x-ui.badge>
                        @else
                            <x-ui.badge :variant="$role === 'admin' ? 'admin' : 'member'" size="xs">
                                {{ $role === 'admin' ? __('kaskelas.roles.admin') : __('kaskelas.roles.member') }}
                            </x-ui.badge>
                        @endif
                        <span class="text-xs text-kk-text-secondary">
                            {{ __('kaskelas.workspace.members_count', ['count' => $memberCount]) }}
                        </span>
                    </div>
                </div>
            </div>

            @if ($role === \App\Models\Group::ROLE_ADMIN || $isCreator)
                <div class="mt-3 flex justify-end">
                    <x-ui.button variant="secondary" size="sm" wire:click="openGroupSettings">
                        {{ __('kaskelas.workspace.edit_group_info') }}
                    </x-ui.button>
                </div>
            @endif

            <div class="mt-4 rounded-xl border border-kk-border/60 bg-kk-bg-secondary p-3.5 sm:p-4">
                <h3 class="text-xs font-bold uppercase tracking-wide text-kk-text-muted">{{ __('kaskelas.workspace.description') }}</h3>
                <p class="mt-2 whitespace-pre-line break-words text-sm leading-relaxed {{ $group->description ? 'text-kk-text' : 'text-kk-text-secondary italic' }}">
                    {{ $group->description ?: __('kaskelas.overview.no_description') }}
                </p>
            </div>

            <dl class="mt-3 grid grid-cols-2 gap-2.5 text-xs">
                <div class="min-w-0 rounded-xl border border-kk-border/60 bg-kk-input/60 p-3">
                    <dt class="text-[11px] text-kk-text-secondary">Pemilik Grup</dt>
                    <dd class="mt-1 break-words font-semibold text-kk-text">{{ $group->creator?->name ?? '—' }}</dd>
                </div>
                <div class="min-w-0 rounded-xl border border-kk-border/60 bg-kk-input/60 p-3">
                    <dt class="text-[11px] text-kk-text-secondary">{{ __('kaskelas.workspace.created_at') }}</dt>
                    <dd class="mt-1 break-words font-semibold text-kk-text">{{ $group->created_at?->translatedFormat('d M Y') ?? '—' }}</dd>
                </div>
            </dl>
        </section>

        <section aria-labelledby="group-information-members-heading" class="space-y-3 rounded-2xl border border-kk-border/70 bg-kk-card p-3.5 shadow-xs sm:p-4">
            <div class="border-b border-kk-border/60 pb-3">
                <h2 id="group-information-members-heading" class="font-display text-base font-bold text-kk-text">{{ __('kaskelas.workspace.members') }}</h2>
                <p class="mt-1 text-xs text-kk-text-secondary">{{ __('kaskelas.members.count_heading', ['count' => $memberCount]) }}</p>
            </div>
            <livewire:group-members :group="$group" :embedded="true" :key="'group-info-members-'.$group->id" />
        </section>

        <section aria-labelledby="group-invitation-code-heading" class="rounded-2xl border border-kk-border/70 bg-kk-card p-4 shadow-xs">
            <h2 id="group-invitation-code-heading" class="font-display text-base font-bold text-kk-text">Kode Undangan</h2>
            @if ($invitation)
                <p class="mt-1 text-xs text-kk-text-secondary">Bagikan kode ini kepada calon anggota grup.</p>
                <div class="mt-3 flex items-center gap-2 rounded-xl border border-kk-border/60 bg-kk-bg-secondary p-2">
                    <code class="min-w-0 flex-1 truncate px-2 font-mono text-sm font-bold tracking-wide text-kk-text">{{ $invitation->code }}</code>
                    <button
                        type="button"
                        x-data
                        @click="navigator.clipboard.writeText(@js($invitation->code)).then(() => $dispatch('toast', { variant: 'success', title: 'Kode undangan', message: 'Kode berhasil disalin.' }))"
                        class="shrink-0 rounded-lg bg-kk-accent px-3 py-2 text-xs font-semibold text-kk-accent-contrast hover:opacity-90"
                    >Salin Kode</button>
                </div>
                @if (! $invitation->isUsable())
                    <p class="mt-2 text-xs text-kk-warning">Kode ini tidak lagi aktif.</p>
                @endif
            @else
                <p class="mt-2 text-sm text-kk-text-secondary">Kode undangan belum tersedia untuk grup ini.</p>
            @endif
        </section>
    </main>
</div>
