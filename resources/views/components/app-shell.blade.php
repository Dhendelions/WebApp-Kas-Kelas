@props([
    'active' => 'home',
])

@php
    $unreadNotifications = auth()->check()
        ? auth()->user()->groupNotifications()->whereNull('read_at')->count()
        : 0;
@endphp

<div class="mx-auto flex w-full flex-col lg:flex-row {{ $active === 'home' ? 'min-h-[calc(100dvh-3.5rem)]' : 'min-h-dvh max-w-lg lg:max-w-5xl' }}">
    {{-- Desktop Global Sidebar --}}
    <aside class="hidden lg:sticky {{ $active === 'home' ? 'lg:top-14 lg:h-[calc(100dvh-3.5rem)]' : 'lg:top-0 lg:h-dvh' }} lg:flex lg:w-64 lg:shrink-0 lg:flex-col lg:justify-between lg:border-r lg:border-kk-border/70 lg:bg-kk-card lg:p-4">
        <div class="space-y-5">
            @unless ($active === 'home')
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 px-1" aria-label="{{ $active === 'settings' ? __('kaskelas.settings.brand_name') : 'KasKelas' }}">
                    <img src="{{ asset('images/logo.png') }}" alt="" class="h-10 w-10 shrink-0 object-contain" />
                    @if ($active === 'settings')
                        <span class="font-display text-lg font-bold tracking-tight text-kk-text">{{ __('kaskelas.settings.brand_name') }}</span>
                    @else
                        <img src="{{ asset('images/nametag.png') }}" alt="KasKelas" class="h-7 w-auto max-w-[130px] object-contain" />
                    @endif
                </a>
            @endunless

            <nav aria-label="{{ __('kaskelas.nav.desktop_aria') }}" class="flex flex-col gap-1">
                <a
                    href="{{ route('home') }}"
                    @if ($active === 'home') aria-current="page" @endif
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition-colors {{ $active === 'home' ? 'bg-kk-accent-soft text-kk-accent font-semibold' : 'text-kk-text-secondary hover:bg-kk-bg-secondary hover:text-kk-text' }}"
                >
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5.5v-6.5h-5V21H4a1 1 0 01-1-1v-9.5z" />
                    </svg>
                    <span>{{ __('kaskelas.nav.home') }}</span>
                </a>

                <a
                    href="{{ route('notifications.index') }}"
                    @if ($active === 'notifications') aria-current="page" @endif
                    class="flex items-center justify-between gap-2 rounded-xl px-3 py-2.5 text-sm font-medium transition-colors {{ $active === 'notifications' ? 'bg-kk-accent-soft text-kk-accent font-semibold' : 'text-kk-text-secondary hover:bg-kk-bg-secondary hover:text-kk-text' }}"
                >
                    <span class="flex items-center gap-3">
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        <span>{{ __('kaskelas.nav.notifications') }}</span>
                    </span>
                    @if ($unreadNotifications > 0)
                        <span class="rounded-full bg-kk-accent px-2 py-0.5 text-[11px] font-bold text-kk-accent-contrast kk-tabular">
                            {{ $unreadNotifications }}
                        </span>
                    @endif
                </a>

                <a
                    href="{{ route('settings.index') }}"
                    @if ($active === 'settings') aria-current="page" @endif
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition-colors {{ $active === 'settings' ? 'bg-kk-accent-soft text-kk-accent font-semibold' : 'text-kk-text-secondary hover:bg-kk-bg-secondary hover:text-kk-text' }}"
                >
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                        <circle cx="12" cy="12" r="3" />
                    </svg>
                    <span>{{ __('kaskelas.nav.settings') }}</span>
                </a>
            </nav>
        </div>

        @if ($active === 'home' && auth()->check())
            @php $sidebarUser = auth()->user(); @endphp
            <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 rounded-2xl border border-kk-border/70 bg-kk-bg-secondary p-3 hover:border-kk-accent/50 transition-colors">
                <x-ui.avatar :name="$sidebarUser->name" :src="$sidebarUser->avatarUrl()" size="sm" class="shrink-0" />
                <div class="min-w-0 flex-1 space-y-0.5">
                    <p class="truncate text-xs font-semibold text-kk-text leading-tight">{{ $sidebarUser->name }}</p>
                    <p class="truncate text-[11px] text-kk-text-secondary kk-tabular leading-tight">{{ $sidebarUser->phone_e164 }}</p>
                </div>
            </a>
        @endif
    </aside>

    {{-- Main Column --}}
    <div class="kk-page-transition flex min-w-0 flex-1 flex-col pb-24 lg:pb-8">
        {{ $slot }}
    </div>

    {{-- Mobile Bottom Navigation --}}
    <x-app-bottom-nav :active="$active" />
</div>
