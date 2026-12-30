<div class="min-h-dvh pb-16">
    @unless ($embedded)
        <x-group-workspace-header
            :group="$group"
            active-tab="chat"
            :member-count="$totalCount"
        />
    @endunless

    <main class="kk-page-transition mx-auto w-full {{ $embedded ? 'max-w-none px-0 py-0' : 'max-w-lg px-3 py-4 sm:px-4 lg:max-w-4xl' }} space-y-4">
        {{-- Balanced Search & Group Settings Row (mobile-first) --}}
        <div class="flex flex-col sm:flex-row sm:items-center gap-2">
            <div class="flex min-h-[42px] w-full sm:flex-1 items-center gap-2 rounded-xl border border-kk-border bg-kk-input px-3 focus-within:border-kk-accent focus-within:ring-1 focus-within:ring-kk-accent">
                <svg class="h-4 w-4 shrink-0 text-kk-text-muted" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd" />
                </svg>
                <input
                    type="search"
                    wire:model.live.debounce.250ms="search"
                    aria-label="{{ __('kaskelas.members.search_aria') }}"
                    placeholder="{{ __('kaskelas.members.search_ph') }}"
                    class="w-full min-w-0 border-0 bg-transparent py-2 text-sm text-kk-text placeholder:text-kk-text-muted focus:outline-none focus:ring-0"
                >
            </div>

            @if ($isAdmin && ! $embedded)
                <div class="flex sm:shrink-0 items-center gap-2">
                    <x-ui.button variant="secondary" wire:click="openSettingsModal" aria-label="{{ __('kaskelas.workspace.edit_group_info') }}">
                        {{ __('kaskelas.workspace.edit_group_info') }}
                    </x-ui.button>
                </div>
            @endif
        </div>

        {{-- Member Count Header --}}
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-semibold text-kk-text">{{ __('kaskelas.members.count_heading', ['count' => $totalCount]) }}</h2>
            <span class="text-xs text-kk-text-secondary">{{ $adminCount }} {{ __('kaskelas.roles.admin') }} • {{ $memberRoleCount }} {{ __('kaskelas.roles.member') }}</span>
        </div>

        {{-- Unified Divided Member List Card (NO overflow-hidden so row 3-dot popups never clip) --}}
        @if ($members->isEmpty())
            <x-ui.empty-state
                title="{{ __('kaskelas.members.empty_title') }}"
                description="{{ __('kaskelas.members.empty_desc') }}"
            />
        @else
            <section aria-label="{{ __('kaskelas.members.count_heading', ['count' => $totalCount]) }}" class="rounded-2xl border border-kk-border/70 bg-kk-card divide-y divide-kk-border/50 shadow-xs">
                @foreach ($members as $member)
                    @php
                        $memberUser = $member->user;
                        $showPhone = $memberUser && ($memberUser->privacySettings()['show_phone_to_group'] ?? false);
                        $isSelf = $memberUser && (int) $memberUser->id === (int) auth()->id();
                    @endphp
                    <div wire:key="member-card-{{ $member->id }}" class="flex items-center justify-between gap-3 p-3.5 first:rounded-t-2xl last:rounded-b-2xl">
                        <div class="flex min-w-0 flex-1 items-center gap-3">
                            <x-ui.avatar :name="$memberUser?->name ?? __('kaskelas.roles.member')" :src="$memberUser?->avatarUrl()" size="sm" class="shrink-0" />
                            <div class="min-w-0 flex-1 space-y-0.5">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <p class="truncate text-sm font-semibold text-kk-text leading-tight">
                                        {{ $memberUser?->name ?? __('kaskelas.roles.member') }}
                                        @if ($isSelf)
                                            <span class="text-xs font-normal text-kk-text-muted">({{ __('kaskelas.home.you') }})</span>
                                        @endif
                                    </p>
                                    <x-ui.badge :variant="$member->role === 'admin' ? 'admin' : 'member'" size="xs">
                                        {{ $member->role === 'admin' ? __('kaskelas.roles.admin') : __('kaskelas.roles.member') }}
                                    </x-ui.badge>
                                    @if ((int) $member->user_id === (int) $group->created_by)
                                        <x-ui.badge variant="accent" size="xs">Pemilik Grup</x-ui.badge>
                                    @endif
                                </div>
                                <p class="truncate text-xs text-kk-text-secondary">
                                    {{ __('kaskelas.members.joined_at', ['date' => $member->joined_at?->translatedFormat('d M Y')]) }}
                                    @if ($showPhone)
                                        • <span class="font-mono kk-tabular">{{ $memberUser->phone_e164 }}</span>
                                    @endif
                                </p>
                            </div>
                        </div>

                        @if ($isAdmin && ! $isSelf && (int) $member->user_id !== (int) $group->created_by)
                            <button
                                type="button"
                                wire:click="openMemberMenu({{ $member->id }})"
                                class="kk-interactive flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-kk-text-secondary hover:bg-kk-input hover:text-kk-text cursor-pointer"
                                aria-label="{{ __('kaskelas.members.member_actions') }}: {{ $memberUser?->name ?? __('kaskelas.roles.member') }}"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                    <path d="M10 3a1.5 1.5 0 110 3 1.5 1.5 0 010-3zM10 8.5a1.5 1.5 0 110 3 1.5 1.5 0 010-3zM11.5 15.5a1.5 1.5 0 10-3 0 1.5 1.5 0 003 0z" />
                                </svg>
                            </button>
                        @endif
                    </div>
                @endforeach
            </section>

            @if ($members->hasPages())
                <div>
                    {{ $members->links() }}
                </div>
            @endif
        @endif

        {{-- Activity log remains on the standalone legacy route, not in Group Info. --}}
        @unless ($embedded)
        <section aria-labelledby="activity-log-heading" class="pt-2 space-y-2.5">
            <h2 id="activity-log-heading" class="text-sm font-semibold text-kk-text">{{ __('kaskelas.members.activity_heading') }}</h2>

            @if ($activityLogs->isEmpty())
                <x-ui.empty-state
                    title="{{ __('kaskelas.activity.empty_title') }}"
                    description="{{ __('kaskelas.activity.empty_desc') }}"
                />
            @else
                <div class="overflow-hidden rounded-2xl border border-kk-border/70 bg-kk-card divide-y divide-kk-border/50 shadow-xs">
                    @foreach ($activityLogs as $log)
                        <div class="flex items-start justify-between gap-3 p-3.5 text-xs">
                            <div class="min-w-0 space-y-0.5">
                                <p class="font-medium text-kk-text">{{ $log->summary }}</p>
                                <p class="text-[11px] text-kk-text-muted">
                                    {{ __('kaskelas.activity.by_actor', ['name' => $log->actor?->name ?? __('kaskelas.roles.system'), 'role' => $log->actor_role ?? __('kaskelas.roles.system')]) }} • {{ $log->created_at?->diffForHumans() }}
                                </p>
                            </div>
                            <x-ui.badge variant="neutral" size="xs">{{ $log->action }}</x-ui.badge>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
        @endunless
    </main>

    {{-- Invite Bottom Sheet / Modal (Admin Only) --}}
    @if (false && $isAdmin && $showInviteSheet)
        @php
            $invStatus = $latestInvitation ? $latestInvitation->statusReason() : 'none';
            $invLink = $latestInvitation ? route('invite.show', ['code' => $latestInvitation->code]) : '';
        @endphp
        <div
            x-data="{
                copiedMsg: '',
                copyText(text, label) {
                    if (!text) return;
                    navigator.clipboard?.writeText(text).then(() => {
                        this.copiedMsg = label;
                        setTimeout(() => this.copiedMsg = '', 2500);
                    }).catch(() => {});
                },
                shareInvite(url, groupName) {
                    if (navigator.share) {
                        navigator.share({
                            title: 'KasKelas',
                            text: groupName,
                            url: url,
                        }).catch(() => {});
                    } else {
                        this.copyText(url, '{{ __('kaskelas.members.copy_link') }}');
                    }
                }
            }"
            @keydown.escape.window="$wire.set('showInviteSheet', false)"
            class="fixed inset-0 z-[90] flex items-center justify-center p-3 sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-label="{{ __('kaskelas.members.invite_title', ['name' => $group->name]) }}"
        >
            <div wire:click="$set('showInviteSheet', false)" class="kk-modal-backdrop fixed inset-0" style="background-color: var(--kk-backdrop);"></div>

            <div class="kk-modal-panel relative z-10 flex max-h-[82dvh] w-full max-w-[350px] sm:max-w-[390px] flex-col overflow-hidden rounded-2xl border border-kk-border bg-kk-card text-kk-text kk-elevated-shadow">

                <div class="flex items-start justify-between gap-2.5 border-b border-kk-border px-4 py-3">
                    <div>
                        <h2 class="text-sm font-bold text-kk-text">{{ __('kaskelas.members.invite_title', ['name' => $group->name]) }}</h2>
                        <p class="text-xs text-kk-text-secondary">{{ __('kaskelas.members.invite_subtitle') }}</p>
                    </div>
                    <button
                        type="button"
                        wire:click="$set('showInviteSheet', false)"
                        class="flex h-8 w-8 items-center justify-center rounded-xl text-kk-text-secondary hover:bg-kk-elevated hover:text-kk-text cursor-pointer"
                        aria-label="{{ __('kaskelas.actions.close') }}"
                    >
                        ✕
                    </button>
                </div>

                <div class="kk-scroll-thin flex-1 space-y-3.5 overflow-y-auto px-4 py-3.5">
                    @if ($latestInvitation)
                        <div class="rounded-2xl border border-kk-border bg-kk-bg-secondary p-3.5 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-kk-text-secondary">Status</span>
                                @if ($invStatus === 'valid')
                                    <x-ui.badge variant="income" size="xs" :dot="true">{{ __('kaskelas.members.invite_active') }}</x-ui.badge>
                                @else
                                    <x-ui.badge variant="expense" size="xs">{{ __('kaskelas.members.invite_revoked') }}</x-ui.badge>
                                @endif
                            </div>

                            <div class="rounded-xl border border-kk-border bg-kk-card p-3 text-center">
                                <p class="text-[11px] font-medium text-kk-text-muted">{{ __('kaskelas.members.invite_code_label') }}</p>
                                <p class="font-mono kk-tabular mt-0.5 text-lg font-bold tracking-wider text-kk-accent">
                                    {{ $latestInvitation->code }}
                                </p>
                            </div>

                            <div class="text-xs text-kk-text-secondary space-y-1">
                                <p class="truncate"><strong>{{ __('kaskelas.members.invite_link_label') }}:</strong> {{ $invLink }}</p>
                                <p>
                                    {{ $latestInvitation->expires_at ? __('kaskelas.members.invite_expires', ['time' => $latestInvitation->expires_at->translatedFormat('d M Y H:i')]) : __('kaskelas.members.invite_no_expiry') }}
                                    · {{ __('kaskelas.members.invite_uses', ['count' => $latestInvitation->uses_count]) }}
                                </p>
                            </div>

                            @if ($invStatus === 'valid')
                                <div class="grid grid-cols-3 gap-1.5 pt-1">
                                    <x-ui.button size="sm" variant="secondary" @click="copyText('{{ $latestInvitation->code }}', 'OK')">
                                        {{ __('kaskelas.members.copy_code') }}
                                    </x-ui.button>
                                    <x-ui.button size="sm" variant="secondary" @click="copyText('{{ $invLink }}', 'OK')">
                                        {{ __('kaskelas.members.copy_link') }}
                                    </x-ui.button>
                                    <x-ui.button size="sm" variant="primary" @click="shareInvite('{{ $invLink }}', '{{ addslashes($group->name) }}')">
                                        {{ __('kaskelas.members.share') }}
                                    </x-ui.button>
                                </div>
                            @endif

                            <p x-show="copiedMsg" x-cloak x-text="copiedMsg" class="text-center text-xs font-semibold text-kk-income"></p>
                        </div>
                    @endif

                    <div class="space-y-3 rounded-2xl border border-kk-border p-3.5">
                        <div class="grid grid-cols-2 gap-2">
                            <x-ui.input label="{{ __('kaskelas.members.expiry_hours') }}" type="number" min="1" max="365" wire:model="inviteExpiryDays" />
                            <x-ui.input label="{{ __('kaskelas.members.max_uses') }}" type="number" min="1" max="1000" wire:model="inviteMaxUses" placeholder="∞" />
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <x-ui.button size="sm" variant="primary" wire:click="regenerateInvitation">
                                {{ __('kaskelas.members.regenerate_invite') }}
                            </x-ui.button>
                            @if ($latestInvitation && $invStatus === 'valid')
                                <x-ui.button size="sm" variant="expense" wire:click="revokeActiveInvitation">
                                    {{ __('kaskelas.members.revoke_invite') }}
                                </x-ui.button>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="border-t border-kk-border bg-kk-bg-secondary/70 px-4 py-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
                    <x-ui.button variant="secondary" :full-width="true" wire:click="$set('showInviteSheet', false)">
                        {{ __('kaskelas.actions.close') }}
                    </x-ui.button>
                </div>
            </div>
        </div>
    @endif

    {{-- Admin Member 3-Dot Action Modal (Centered, never rendered for own row) --}}
    @if ($isAdmin && $menuMember && (int) $menuMember->user_id !== (int) auth()->id())
        <div
            class="fixed inset-0 z-[90] flex items-center justify-center p-3 sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-label="{{ __('kaskelas.members.member_actions') }}"
            x-data
            @keydown.escape.window="$wire.closeMemberMenu()"
        >
            <div wire:click="closeMemberMenu" class="kk-modal-backdrop fixed inset-0" style="background-color: var(--kk-backdrop);"></div>

            <div class="kk-modal-panel relative z-10 w-full max-w-[320px] rounded-2xl border border-kk-border bg-kk-card p-3.5 text-kk-text kk-elevated-shadow space-y-3">
                <div class="flex items-center justify-between gap-2 border-b border-kk-border pb-2.5">
                    <div class="min-w-0">
                        <h2 class="truncate text-sm font-bold text-kk-text">{{ $menuMember->user?->name ?? __('kaskelas.roles.member') }}</h2>
                        <p class="text-[11px] text-kk-text-secondary">{{ __('kaskelas.members.member_actions') }}</p>
                    </div>
                    <button type="button" wire:click="closeMemberMenu" class="kk-interactive flex h-8 w-8 items-center justify-center rounded-xl text-kk-text-secondary hover:bg-kk-elevated hover:text-kk-text cursor-pointer" aria-label="{{ __('kaskelas.actions.close') }}">✕</button>
                </div>

                <div class="flex flex-col gap-1.5">
                    @if ($menuMember->role === 'member')
                        <x-ui.button variant="secondary" :full-width="true" wire:click="promptMemberAction({{ $menuMember->id }}, 'promote')">
                            {{ __('kaskelas.members.promote') }}
                        </x-ui.button>
                    @else
                        <x-ui.button variant="secondary" :full-width="true" wire:click="promptMemberAction({{ $menuMember->id }}, 'demote')">
                            {{ __('kaskelas.members.demote') }}
                        </x-ui.button>
                    @endif

                    @if ($menuMember->role === 'member' || $isCreator)
                        <x-ui.button variant="danger" :full-width="true" wire:click="promptMemberAction({{ $menuMember->id }}, 'remove')">
                            {{ __('kaskelas.members.remove') }}
                        </x-ui.button>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Admin Group Settings Centered Modal --}}
    @if ($isAdmin && $showSettingsModal)
        <div
            class="fixed inset-0 z-[90] flex items-center justify-center p-3 sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-label="{{ __('kaskelas.members.group_settings') }}"
            x-data
            @keydown.escape.window="$wire.set('showSettingsModal', false)"
        >
            <div wire:click="$set('showSettingsModal', false)" class="kk-modal-backdrop fixed inset-0" style="background-color: var(--kk-backdrop);"></div>

            <form wire:submit="saveGroupSettings" class="kk-modal-panel relative z-10 flex max-h-[82dvh] w-full max-w-[350px] sm:max-w-[390px] flex-col overflow-hidden rounded-2xl border border-kk-border bg-kk-card text-kk-text kk-elevated-shadow">
                <div class="border-b border-kk-border px-4 py-3">
                    <h2 class="text-sm font-bold text-kk-text">{{ __('kaskelas.members.group_settings') }}</h2>
                    <p class="text-xs text-kk-text-secondary">{{ __('kaskelas.members.group_settings_sub') }}</p>
                </div>

                <div class="space-y-3 px-4 py-3.5">
                    <x-ui.input label="{{ __('kaskelas.home.group_name') }}" name="editGroupName" wire:model="editGroupName" :error="$errors->first('editGroupName')" :required="true" />

                    <div class="space-y-2">
                        <span class="block text-xs font-semibold text-kk-text-secondary">{{ __('kaskelas.home.group_avatar') }}</span>
                        <div class="flex items-center gap-3">
                            <x-ui.avatar
                                :name="$group->name"
                                :src="$editGroupAvatar?->temporaryUrl() ?? $group->avatarUrl()"
                                size="lg"
                            />
                            <label class="kk-interactive inline-flex min-h-10 cursor-pointer items-center rounded-xl border border-kk-border px-3 text-xs font-semibold text-kk-text hover:bg-kk-bg-secondary">
                                {{ __('kaskelas.home.choose_group_avatar') }}
                                <input type="file" wire:model="editGroupAvatar" accept="image/*" class="sr-only">
                            </label>
                        </div>
                        @error('editGroupAvatar')<p class="text-xs text-kk-expense">{{ $message }}</p>@enderror
                    </div>

                    <div class="space-y-1.5">
                        <label for="edit-group-desc" class="block text-xs font-semibold text-kk-text-secondary">{{ __('kaskelas.home.group_desc') }}</label>
                        <textarea id="edit-group-desc" rows="2" wire:model="editGroupDescription" class="w-full rounded-xl border border-kk-border bg-kk-input px-3 py-2 text-sm text-kk-text focus:border-kk-accent focus:outline-none"></textarea>
                    </div>

                </div>

                <div class="grid grid-cols-2 gap-2 border-t border-kk-border bg-kk-bg-secondary/70 px-4 py-3">
                    <x-ui.button variant="secondary" wire:click="$set('showSettingsModal', false)">{{ __('kaskelas.actions.cancel') }}</x-ui.button>
                    <x-ui.button type="submit" variant="primary">{{ __('kaskelas.actions.save') }}</x-ui.button>
                </div>
            </form>
        </div>
    @endif

    {{-- Destructive / Role Change Confirmation Modal (Admin Only) --}}
    @if ($isAdmin && $confirmMember)
        @php
            $targetName = $confirmMember->user?->name ?? __('kaskelas.roles.member');
            $actionTitle = match ($confirmActionType) {
                'promote' => __('kaskelas.members.confirm_promote', ['name' => $targetName]),
                'demote' => __('kaskelas.members.confirm_demote', ['name' => $targetName]),
                'remove' => __('kaskelas.members.confirm_remove', ['name' => $targetName]),
                default => __('kaskelas.members.confirm_action'),
            };
        @endphp
        <div
            class="fixed inset-0 z-[90] flex items-center justify-center p-3 sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-label="{{ $actionTitle }}"
            x-data
            @keydown.escape.window="$wire.cancelMemberAction()"
        >
            <div wire:click="cancelMemberAction" class="kk-modal-backdrop fixed inset-0" style="background-color: var(--kk-backdrop);"></div>

            <div class="kk-modal-panel relative z-10 w-full max-w-[340px] sm:max-w-[360px] rounded-2xl border border-kk-border bg-kk-card p-4 text-kk-text kk-elevated-shadow space-y-3.5">
                <div class="space-y-1">
                    <h2 class="text-sm font-bold text-kk-text">{{ $actionTitle }}</h2>
                    <p class="text-xs leading-relaxed text-kk-text-secondary">
                        {{ __('kaskelas.members.action_note') }}
                    </p>
                </div>

                @if ($errors->has('memberAction'))
                    <x-ui.alert variant="error">
                        {{ $errors->first('memberAction') }}
                    </x-ui.alert>
                @endif

                <div class="grid grid-cols-2 gap-2">
                    <x-ui.button variant="secondary" wire:click="cancelMemberAction">{{ __('kaskelas.actions.cancel') }}</x-ui.button>
                    <x-ui.button :variant="$confirmActionType === 'remove' ? 'danger' : 'primary'" wire:click="executeMemberAction">
                        {{ __('kaskelas.actions.confirm_continue') }}
                    </x-ui.button>
                </div>
            </div>
        </div>
    @endif
</div>
