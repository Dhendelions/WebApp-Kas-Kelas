<x-layouts.app title="{{ __('kaskelas.notifications.title') }} — {{ __('kaskelas.app_name') }}">
    <x-app-shell active="notifications">
        <x-ui.header title="{{ __('kaskelas.notifications.title') }}" subtitle="{{ __('kaskelas.notifications.subtitle') }}" back-href="{{ route('home') }}">
            <x-slot:actions>
                @if ($notifications->whereNull('read_at')->isNotEmpty())
                    <form method="POST" action="{{ route('notifications.read-all') }}">
                        @csrf
                        <x-ui.button type="submit" variant="secondary" size="sm">{{ __('kaskelas.actions.mark_read') }}</x-ui.button>
                    </form>
                @endif
            </x-slot:actions>
        </x-ui.header>

        <main x-data="{ cat: 'all' }" class="kk-page-transition mx-auto w-full max-w-lg lg:max-w-none space-y-4 px-4 py-4">
            @if (session('status'))
                <x-ui.alert variant="success" :dismissible="true">
                    {{ session('status') }}
                </x-ui.alert>
            @endif

            {{-- Category Filter Chips (Iuran removed) --}}
            <div class="kk-scroll-thin flex items-center gap-2 overflow-x-auto pb-1" role="group" aria-label="{{ __('kaskelas.notifications.title') }}">
                @foreach ([
                    'all' => __('kaskelas.notifications.filter_all', ['count' => $categoryCounts['all'] ?? 0]),
                    'chat' => __('kaskelas.notifications.filter_chat'),
                    'voting' => __('kaskelas.notifications.filter_voting'),
                    'info' => __('kaskelas.notifications.filter_info'),
                ] as $catKey => $catLabel)
                    <button
                        type="button"
                        @click="cat = '{{ $catKey }}'"
                        :class="cat === '{{ $catKey }}' ? 'bg-kk-accent text-kk-accent-contrast border-kk-accent' : 'bg-kk-card border-kk-border text-kk-text-secondary hover:text-kk-text'"
                        class="shrink-0 rounded-full border px-3.5 py-1.5 text-xs font-semibold transition-colors cursor-pointer"
                    >
                        {{ $catLabel }}
                    </button>
                @endforeach
            </div>

            @if ($notifications->isEmpty())
                <x-ui.empty-state
                    title="{{ __('kaskelas.notifications.empty_title') }}"
                    description="{{ __('kaskelas.notifications.empty_desc') }}"
                />
            @else
                <section aria-label="{{ __('kaskelas.notifications.title') }}" class="overflow-hidden rounded-2xl border border-kk-border/70 bg-kk-card divide-y divide-kk-border/50 shadow-xs">
                    @foreach ($notifications as $notif)
                        @php
                            $cat = $notif->resolved_category ?? 'info';
                            if ($cat === 'iuran') {
                                $cat = 'info';
                            }
                            $isUnread = $notif->read_at === null;
                            $targetUrl = $notif->action_url ?: ($notif->group ? route('groups.chat', ['group' => $notif->group->id]) : null);

                            $catMeta = match ($cat) {
                                'voting' => [__('kaskelas.notifications.cat_voting'), 'bg-kk-info-soft text-kk-info', 'text-kk-info'],
                                'chat' => [__('kaskelas.notifications.cat_chat'), 'bg-kk-accent text-kk-accent-contrast', 'text-kk-accent'],
                                default => [__('kaskelas.notifications.cat_info'), 'bg-kk-bg-secondary text-kk-text', 'text-kk-text-secondary'],
                            };
                            [$catTitle, $circleClass, $labelClass] = $catMeta;
                        @endphp
                        <div
                            x-show="cat === 'all' || cat === '{{ $cat }}'"
                            class="flex items-start gap-3 p-4 transition-colors {{ $isUnread ? 'bg-kk-accent-soft/20' : 'hover:bg-kk-bg-secondary/60' }}"
                        >
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $circleClass }}" aria-hidden="true">
                                @if ($cat === 'voting')
                                    ✓
                                @elseif ($cat === 'chat')
                                    💬
                                @else
                                    !
                                @endif
                            </div>

                            <div class="min-w-0 flex-1 space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-semibold {{ $labelClass }}">
                                        {{ $catTitle }} @if ($notif->group) · {{ $notif->group->name }} @endif
                                    </span>
                                    <span class="inline-flex shrink-0 items-center gap-1.5 text-[11px] text-kk-text-muted kk-tabular">
                                        @if ($isUnread)
                                            <span class="h-2 w-2 rounded-full bg-kk-accent" aria-label="Unread"></span>
                                        @endif
                                        {{ $notif->created_at?->diffForHumans() }}
                                    </span>
                                </div>

                                <h2 class="text-sm font-semibold text-kk-text">{{ $notif->title }}</h2>

                                @if ($notif->body)
                                    <p class="text-xs leading-relaxed text-kk-text-secondary">{{ $notif->body }}</p>
                                @endif

                                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                                    @if ($targetUrl)
                                        <a href="{{ $targetUrl }}" class="text-xs font-semibold text-kk-accent hover:underline">
                                            {{ __('kaskelas.notifications.open_target', ['name' => $notif->group?->name ?? __('kaskelas.notifications.page_fallback')]) }}
                                        </a>
                                    @else
                                        <span></span>
                                    @endif

                                    @if ($isUnread)
                                        <form method="POST" action="{{ route('notifications.read', $notif) }}">
                                            @csrf
                                            <button type="submit" class="text-[11px] font-semibold text-kk-text-secondary hover:text-kk-accent cursor-pointer">
                                                {{ __('kaskelas.actions.mark_read') }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </section>
            @endif
        </main>
    </x-app-shell>
</x-layouts.app>
