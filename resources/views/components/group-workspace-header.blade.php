@props([
    'group',
    'activeTab' => 'chat',
    'memberCount' => 0,
    'unreadChatCount' => 0,
])

<header class="sticky top-0 z-30 border-b border-kk-border/70 bg-kk-card/95 backdrop-blur-md">
    <div class="mx-auto w-full max-w-lg lg:max-w-4xl">
        <div class="flex h-14 items-center justify-between gap-3 px-3 sm:px-4">
            <div class="flex min-w-0 flex-1 items-center gap-2">
                <a
                    href="{{ route('home') }}"
                    class="kk-interactive flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-kk-text-secondary hover:bg-kk-elevated hover:text-kk-text"
                    aria-label="{{ __('kaskelas.nav.back_home') }}"
                >
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M17 10a.75.75 0 01-.75.75H5.612l4.158 3.96a.75.75 0 11-1.04 1.08l-5.5-5.25a.75.75 0 010-1.08l5.5-5.25a.75.75 0 111.04 1.08L5.612 9.25H16.25A.75.75 0 0117 10z" clip-rule="evenodd" />
                    </svg>
                </a>

                <a
                    href="{{ route('groups.info', ['group' => $group->id]) }}"
                    aria-label="{{ __('kaskelas.workspace.open_group_info') }}"
                    class="kk-interactive flex min-w-0 flex-1 items-center gap-2.5 rounded-xl text-left group focus-visible:outline-2 focus-visible:outline-kk-accent"
                >
                    <x-ui.avatar :name="$group->name" :src="$group->avatarUrl()" size="sm" class="shrink-0" />
                    <div class="min-w-0 flex-1">
                        <h1 class="truncate text-sm font-semibold text-kk-text transition-colors group-hover:text-kk-accent leading-tight">{{ $group->name }}</h1>
                        <p class="flex items-center gap-1.5 truncate text-xs text-kk-text-secondary leading-tight">
                            <span class="inline-block h-2 w-2 shrink-0 rounded-full bg-kk-accent" aria-hidden="true"></span>
                            <span class="truncate">{{ __('kaskelas.workspace.members_count', ['count' => $memberCount]) }}</span>
                        </p>
                    </div>
                </a>
            </div>
        </div>

        <x-ui.tabs label="{{ __('kaskelas.workspace.tabs_aria') }}">
            <x-ui.tab-item
                :active="$activeTab === 'chat'"
                href="{{ route('groups.chat', ['group' => $group->id]) }}"
                :badge="$unreadChatCount > 0 ? $unreadChatCount : null"
            >
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M3 4.75A2.75 2.75 0 015.75 2h8.5A2.75 2.75 0 0117 4.75v6.5A2.75 2.75 0 0114.25 14h-4.1l-3.62 2.72A1 1 0 015 15.92V14.1a2.75 2.75 0 01-2-2.65v-6.7z" /></svg>
                <span>{{ __('kaskelas.tabs.chat') }}</span>
            </x-ui.tab-item>
            <x-ui.tab-item
                :active="$activeTab === 'class_cash'"
                href="{{ route('groups.class-cash', ['group' => $group->id]) }}"
            >
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 8.5h15a3 3 0 0 1 3 3v6a2 2 0 0 1-2 2H5a3 3 0 0 1-3-3v-9a3 3 0 0 1 3-3h13" />
                    <path d="M2 9h15a2 2 0 0 1 2 2v2h-4a2 2 0 0 0 0 4h6" />
                    <path d="M17 13h.01" />
                </svg>
                <span>{{ __('kaskelas.tabs.class_cash') }}</span>
            </x-ui.tab-item>
            <x-ui.tab-item
                :active="$activeTab === 'transactions'"
                href="{{ route('groups.transactions', ['group' => $group->id]) }}"
            >
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M4 3.5a.75.75 0 011.5 0v1.19l2.28-2.28a.75.75 0 011.06 1.06L6.56 5.75h1.19a.75.75 0 010 1.5H4.75A.75.75 0 014 6.5V3.5zm12 13a.75.75 0 01-1.5 0v-1.19l-2.28 2.28a.75.75 0 01-1.06-1.06l2.28-2.28h-1.19a.75.75 0 010-1.5h3a.75.75 0 01.75.75v3zM4 10h12v1.5H4V10z" /></svg>
                <span>{{ __('kaskelas.tabs.transactions') }}</span>
            </x-ui.tab-item>
            <x-ui.tab-item
                :active="$activeTab === 'finance'"
                href="{{ route('groups.finance', ['group' => $group->id]) }}"
            >
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M3 15.5V17h14v-1.5H3zm1-1.75h2.5V9H4v4.75zm4 0h2.5V4H8v9.75zm4 0h2.5V7H12v6.75zm4 0h1V2h-1v11.75z" /></svg>
                <span>{{ __('kaskelas.tabs.finance') }}</span>
            </x-ui.tab-item>
            <x-ui.tab-item
                :active="$activeTab === 'community'"
                href="{{ route('groups.community', ['group' => $group->id]) }}"
            >
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 2a4 4 0 100 8 4 4 0 000-8zM2.5 16a5.5 5.5 0 0111 0v1h-11v-1zm11.8-4.5a5 5 0 013.2 4.5v1h-2.5v-1a7 7 0 00-1.2-3.9 5 5 0 00.5-.6zM14 2.2a4 4 0 010 7.6 5.5 5.5 0 000-7.6z" /></svg>
                <span>{{ __('kaskelas.tabs.community') }}</span>
            </x-ui.tab-item>
            <x-ui.tab-item
                :active="$activeTab === 'activity'"
                href="{{ route('groups.activity', ['group' => $group->id]) }}"
            >
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M2 10h3l2-5 4 10 2-5h5v1.5h-4l-3 7-4-10-1 3H2V10z" /></svg>
                <span>{{ __('kaskelas.tabs.activity') }}</span>
            </x-ui.tab-item>
        </x-ui.tabs>
    </div>
</header>
