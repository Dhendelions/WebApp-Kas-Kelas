@props([
    'title' => 'KasKelas',
    'subtitle' => null,
    'backHref' => null,
    'showBrand' => true,
    'showProfile' => false,
    'titleClass' => null,
    'subtitleClass' => null,
    'splitBrand' => false,
    'fullWidth' => false,
])

<header class="sticky top-0 z-30 border-b border-kk-border/70 bg-kk-card/95 backdrop-blur-md">
    <div class="mx-auto flex h-14 w-full items-center justify-between gap-3 px-3.5 sm:px-5 {{ $fullWidth ? 'max-w-none' : 'max-w-lg lg:max-w-none' }}">
        <div class="flex min-w-0 flex-1 items-center gap-2.5">
            @if ($backHref)
                <a
                    href="{{ $backHref }}"
                    class="kk-interactive flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-kk-text-secondary hover:bg-kk-elevated hover:text-kk-text"
                    aria-label="{{ __('kaskelas.nav.back') }}"
                >
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M17 10a.75.75 0 01-.75.75H5.612l4.158 3.96a.75.75 0 11-1.04 1.08l-5.5-5.25a.75.75 0 010-1.08l5.5-5.25a.75.75 0 111.04 1.08L5.612 9.25H16.25A.75.75 0 0117 10z" clip-rule="evenodd" />
                    </svg>
                </a>
            @elseif ($showBrand)
                <img src="{{ asset('images/logo.png') }}" alt="" class="h-10 w-10 shrink-0 object-contain" />
            @endif

            <div class="min-w-0">
                <h1 class="font-display truncate text-kk-text leading-tight {{ $titleClass ?? 'text-base sm:text-lg font-semibold tracking-tight' }}">
                    @if ($splitBrand)
                        <span class="font-bold tracking-tight text-kk-text">Kas</span><span class="font-bold tracking-tight text-kk-income"> Kita</span>
                    @else
                        {{ $title }}
                    @endif
                </h1>
                @if ($subtitle)
                    <p class="{{ $subtitleClass ?? 'truncate text-[11px] font-medium text-kk-text-secondary leading-tight' }}">{{ $subtitle }}</p>
                @endif
            </div>
        </div>

        <div class="flex shrink-0 items-center gap-2">
            {{ $actions ?? '' }}

            @if ($showProfile)
                <x-ui.profile-popover :show-logout="auth()->check()" />
            @endif
        </div>
    </div>
</header>
