@props([
    'name' => null,
    'email' => null,
    'phone' => null,
    'avatarSrc' => null,
    'role' => null,
    'profileUrl' => null,
    'settingsUrl' => null,
    'showLogout' => false,
])

@php
    $authUser = auth()->user();
    $displayName = $name ?? $authUser?->name ?? 'Alya Putri';
    $displayEmail = $email ?? $authUser?->email ?? 'alya.putri@kaskelas.test';
    $displayPhone = $phone ?? $authUser?->phone_e164 ?? '+62 812-3456-7890';
    $displayAvatar = $avatarSrc ?? $authUser?->avatarUrl();
    $resolvedProfileUrl = $profileUrl ?? (Route::has('profile.edit') ? route('profile.edit') : '#profil');
    $resolvedSettingsUrl = $settingsUrl ?? (Route::has('settings.index') ? route('settings.index') : '#pengaturan');
@endphp

<div
    x-data="{
        open: false,
        id: 'profile-popover-' + Math.random().toString(36).slice(2, 7),
        toggle() {
            if (this.open) {
                this.open = false;
                return;
            }
            window.dispatchEvent(new CustomEvent('kk-close-popups', { detail: this.id }));
            this.open = true;
        }
    }"
    x-on:kk-close-popups.window="if ($event.detail !== id) open = false"
    @keydown.escape.window="if (open) open = false"
    class="inline-flex items-center"
>
    <button
        type="button"
        @click="toggle()"
        aria-haspopup="dialog"
        :aria-expanded="open"
        aria-label="{{ __('kaskelas.actions.view_profile') }}"
        class="kk-interactive flex h-9 items-center justify-center gap-2 rounded-full border border-kk-border bg-kk-elevated p-0.5 sm:pr-2.5 hover:border-kk-accent/50 cursor-pointer focus-visible:outline-2 focus-visible:outline-kk-accent"
    >
        <x-ui.avatar :name="$displayName" :src="$displayAvatar" size="xs" :online="true" class="shrink-0" />
        <span class="hidden sm:inline max-w-[100px] truncate text-xs font-semibold text-kk-text leading-none">{{ $displayName }}</span>
        <svg class="hidden sm:block h-3.5 w-3.5 shrink-0 text-kk-text-secondary" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
        </svg>
    </button>

    {{-- Centered Account Popup Modal (teleported to body so never clipped by sticky backdrop header) --}}
    <template x-teleport="body">
        <div
            x-show="open"
            x-cloak
            class="fixed inset-0 z-[95] flex items-center justify-center p-3 sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-label="{{ __('kaskelas.settings.categories.profile') }}"
        >
            <div
                x-show="open"
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-120"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @click="open = false"
                class="kk-modal-backdrop fixed inset-0"
                style="background-color: var(--kk-backdrop);"
            ></div>

            <div
                x-show="open"
                x-transition:enter="transition ease-out duration-170"
                x-transition:enter-start="opacity-0 scale-95 translate-y-1.5"
                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                x-transition:leave="transition ease-in duration-120"
                x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                x-transition:leave-end="opacity-0 scale-95 translate-y-1.5"
                class="relative z-10 flex max-h-[82dvh] w-full max-w-[340px] sm:max-w-[360px] flex-col overflow-hidden rounded-2xl border border-kk-border bg-kk-card text-kk-text kk-elevated-shadow"
            >
                <div class="flex items-center justify-between gap-2 border-b border-kk-border px-4 py-3">
                    <h2 class="text-sm font-bold text-kk-text">{{ __('kaskelas.settings.categories.profile') }}</h2>
                    <button
                        type="button"
                        @click="open = false"
                        class="kk-interactive flex h-8 w-8 items-center justify-center rounded-xl text-kk-text-secondary hover:bg-kk-elevated hover:text-kk-text cursor-pointer"
                        aria-label="{{ __('kaskelas.actions.close') }}"
                    >
                        <svg class="h-4.5 w-4.5" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                        </svg>
                    </button>
                </div>

                <div class="kk-scroll-thin flex-1 space-y-3.5 overflow-y-auto p-4">
                    <div class="flex items-center gap-3 rounded-xl border border-kk-border/70 bg-kk-bg-secondary p-3">
                        <x-ui.avatar :name="$displayName" :src="$displayAvatar" size="md" :accent-ring="true" class="shrink-0" />
                        <div class="min-w-0 flex-1 space-y-0.5">
                            <div class="flex items-center gap-1.5">
                                <p class="truncate text-sm font-bold text-kk-text leading-tight">{{ $displayName }}</p>
                                @if ($role)
                                    <x-ui.badge variant="admin" size="xs">{{ $role }}</x-ui.badge>
                                @endif
                            </div>
                            <p class="truncate text-xs text-kk-text-secondary leading-tight">{{ $displayEmail }}</p>
                            <p class="kk-tabular truncate text-[11px] font-medium text-kk-accent leading-tight">{{ $displayPhone }}</p>
                        </div>
                    </div>

                    <div class="flex flex-col gap-2">
                        <x-ui.button href="{{ $resolvedProfileUrl }}" variant="primary" size="md" :full-width="true" @click="open = false">
                            {{ __('kaskelas.actions.view_profile') }}
                        </x-ui.button>
                        <x-ui.button href="{{ $resolvedSettingsUrl }}" variant="secondary" size="md" :full-width="true" @click="open = false">
                            {{ __('kaskelas.actions.account_settings') }}
                        </x-ui.button>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
