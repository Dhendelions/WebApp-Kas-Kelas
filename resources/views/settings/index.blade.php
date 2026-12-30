<x-layouts.app title="{{ __('kaskelas.settings.title') }} — {{ __('kaskelas.settings.brand_name') }}">
    <x-app-shell active="settings">
        <x-ui.header
            title="{{ __('kaskelas.settings.title') }}"
            subtitle="{{ __('kaskelas.settings.subtitle') }}"
            back-href="{{ route('home') }}"
        />

        <main class="kk-page-transition mx-auto w-full max-w-3xl space-y-3 px-3.5 py-4 sm:px-5 lg:max-w-5xl">
            @if (session('status'))
                <x-ui.alert variant="success" :dismissible="true">
                    {{ session('status') }}
                </x-ui.alert>
            @endif

            <details open class="group overflow-hidden rounded-2xl border border-kk-border/70 bg-kk-card shadow-xs">
                <summary class="flex min-h-[76px] cursor-pointer list-none items-center gap-3 px-4 py-3.5 sm:px-5 [&::-webkit-details-marker]:hidden">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-kk-accent-soft text-kk-accent" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <circle cx="12" cy="8" r="3.5" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 20a7 7 0 0114 0" />
                        </svg>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block font-display text-base font-bold text-kk-text">{{ __('kaskelas.settings.account_heading') }}</span>
                        <span class="mt-0.5 block text-xs text-kk-text-secondary">{{ __('kaskelas.settings.account_summary') }}</span>
                    </span>
                    <svg class="h-4 w-4 shrink-0 text-kk-text-muted transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.22 7.22a.75.75 0 011.06 0L10 10.94l3.72-3.72a.75.75 0 111.06 1.06l-4.25 4.25a.75.75 0 01-1.06 0L5.22 8.28a.75.75 0 010-1.06z" clip-rule="evenodd" />
                    </svg>
                </summary>

                <div class="space-y-3 border-t border-kk-border/70 bg-kk-bg-secondary/25 p-3 sm:p-4">
                    <section class="rounded-xl border border-kk-border/70 bg-kk-card p-4">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex min-w-0 items-center gap-3">
                                <x-ui.avatar :name="$user->name" :src="$user->avatarUrl()" size="md" :accent-ring="true" class="shrink-0" />
                                <div class="min-w-0">
                                    <h2 class="truncate text-sm font-bold text-kk-text">{{ $user->name }}</h2>
                                    <p class="truncate text-xs text-kk-text-secondary">{{ $user->email }}</p>
                                    <p class="kk-tabular truncate text-xs font-medium text-kk-accent">{{ $user->phone_e164 }}</p>
                                </div>
                            </div>
                            <x-ui.button href="{{ route('profile.edit') }}" variant="secondary" size="sm" class="shrink-0 self-start sm:self-center">
                                {{ __('kaskelas.settings.edit_profile') }}
                            </x-ui.button>
                        </div>
                    </section>

                    <div class="grid gap-3 lg:grid-cols-2">
                        <section class="rounded-xl border border-kk-border/70 bg-kk-card p-4">
                            <div class="mb-3">
                                <h2 class="text-sm font-bold text-kk-text">{{ __('kaskelas.settings.password_section') }}</h2>
                                <p class="mt-1 text-xs text-kk-text-secondary">{{ __('kaskelas.settings.password_help') }}</p>
                            </div>
                            <form method="POST" action="{{ route('settings.password.update') }}" class="space-y-3">
                                @csrf
                                @method('PUT')

                                <x-ui.input
                                    :label="__('kaskelas.settings.password_current')"
                                    name="current_password"
                                    type="password"
                                    autocomplete="current-password"
                                    :error="$errors->first('current_password')"
                                    :required="true"
                                />
                                <x-ui.input
                                    :label="__('kaskelas.settings.password_new')"
                                    name="password"
                                    type="password"
                                    autocomplete="new-password"
                                    :error="$errors->first('password')"
                                    :required="true"
                                />
                                <x-ui.input
                                    :label="__('kaskelas.settings.password_confirm')"
                                    name="password_confirmation"
                                    type="password"
                                    autocomplete="new-password"
                                    :error="$errors->first('password_confirmation')"
                                    :required="true"
                                />
                                <x-ui.button type="submit" variant="secondary" :full-width="true">
                                    {{ __('kaskelas.settings.password_save') }}
                                </x-ui.button>
                            </form>
                        </section>

                        <section class="space-y-3 rounded-xl border border-kk-border/70 bg-kk-card p-4">
                            <div>
                                <h2 class="text-sm font-bold text-kk-text">{{ __('kaskelas.settings.session_security') }}</h2>
                                <p class="mt-1 text-xs leading-relaxed text-kk-text-secondary">
                                    {{ __('kaskelas.settings.active_sessions_desc', ['count' => $activeSessionsCount]) }}
                                </p>
                            </div>
                            <p class="rounded-lg bg-kk-bg-secondary px-3 py-2 text-xs leading-relaxed text-kk-text-secondary">
                                {{ __('kaskelas.settings.sessions_unavailable') }}
                            </p>
                            <x-ui.button href="{{ route('account.phone.edit') }}" variant="outline" size="sm">
                                {{ __('kaskelas.settings.change_phone_btn') }}
                            </x-ui.button>
                        </section>
                    </div>

                    <details class="group rounded-xl border border-kk-border/70 bg-kk-card">
                        <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-sm font-semibold text-kk-text [&::-webkit-details-marker]:hidden">
                            <span>{{ __('kaskelas.settings.categories.privacy') }}</span>
                            <svg class="h-4 w-4 shrink-0 text-kk-text-muted transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.22 7.22a.75.75 0 011.06 0L10 10.94l3.72-3.72a.75.75 0 111.06 1.06l-4.25 4.25a.75.75 0 01-1.06 0L5.22 8.28a.75.75 0 010-1.06z" clip-rule="evenodd" />
                            </svg>
                        </summary>
                        <div class="border-t border-kk-border/60 p-4">
                            <form method="POST" action="{{ route('settings.preferences.update') }}" class="space-y-3">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="section" value="privacy">

                                <label class="flex min-h-[48px] cursor-pointer items-start justify-between gap-3 rounded-lg bg-kk-bg-secondary p-3">
                                    <span class="min-w-0">
                                        <span class="block text-xs font-semibold text-kk-text">{{ __('kaskelas.settings.read_receipts_label') }}</span>
                                        <span class="mt-0.5 block text-[11px] text-kk-text-secondary">{{ __('kaskelas.settings.read_receipts_desc') }}</span>
                                    </span>
                                    <input type="checkbox" name="show_read_receipts" value="1" @checked($privacy['show_read_receipts'] ?? true) class="peer sr-only">
                                    <span aria-hidden="true" class="relative h-6 w-11 shrink-0 rounded-full bg-kk-border transition-colors before:absolute before:left-1 before:top-1 before:h-4 before:w-4 before:rounded-full before:bg-white before:transition-transform before:content-[''] peer-checked:bg-kk-accent peer-checked:before:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-kk-accent"></span>
                                </label>

                                <label class="flex min-h-[48px] cursor-pointer items-start justify-between gap-3 rounded-lg bg-kk-bg-secondary p-3">
                                    <span class="min-w-0">
                                        <span class="block text-xs font-semibold text-kk-text">{{ __('kaskelas.settings.show_phone_label') }}</span>
                                        <span class="mt-0.5 block text-[11px] text-kk-text-secondary">{{ __('kaskelas.settings.show_phone_desc') }}</span>
                                    </span>
                                    <input type="checkbox" name="show_phone_to_group" value="1" @checked($privacy['show_phone_to_group'] ?? false) class="peer sr-only">
                                    <span aria-hidden="true" class="relative h-6 w-11 shrink-0 rounded-full bg-kk-border transition-colors before:absolute before:left-1 before:top-1 before:h-4 before:w-4 before:rounded-full before:bg-white before:transition-transform before:content-[''] peer-checked:bg-kk-accent peer-checked:before:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-kk-accent"></span>
                                </label>

                                <x-ui.button type="submit" variant="secondary" size="sm">
                                    {{ __('kaskelas.settings.save_privacy') }}
                                </x-ui.button>
                            </form>
                        </div>
                    </details>

                    <details class="group rounded-xl border border-kk-border/70 bg-kk-card">
                        <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-sm font-semibold text-kk-text [&::-webkit-details-marker]:hidden">
                            <span>{{ __('kaskelas.settings.account_log_title') }}</span>
                            <svg class="h-4 w-4 shrink-0 text-kk-text-muted transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.22 7.22a.75.75 0 011.06 0L10 10.94l3.72-3.72a.75.75 0 111.06 1.06l-4.25 4.25a.75.75 0 01-1.06 0L5.22 8.28a.75.75 0 010-1.06z" clip-rule="evenodd" />
                            </svg>
                        </summary>
                        <div class="space-y-3 border-t border-kk-border/60 p-4">
                            <div class="flex flex-wrap gap-1">
                                @foreach ([
                                    'all' => __('kaskelas.settings.account_log_all'),
                                    'auth' => __('kaskelas.settings.account_log_auth'),
                                    'settings' => __('kaskelas.settings.account_log_settings'),
                                    'profile' => __('kaskelas.settings.account_log_profile'),
                                ] as $logType => $logLabel)
                                    <a
                                        href="{{ route('settings.index', $logType === 'all' ? [] : ['log_type' => $logType]) }}"
                                        class="rounded-full px-3 py-1.5 text-[11px] font-semibold transition-colors {{ ($accountLogFilter ?? 'all') === $logType ? 'bg-kk-accent text-kk-accent-contrast' : 'border border-kk-border bg-kk-bg-secondary text-kk-text-secondary hover:text-kk-text' }}"
                                    >{{ $logLabel }}</a>
                                @endforeach
                            </div>

                            @if (empty($accountLogs) || $accountLogs->isEmpty())
                                <p class="text-xs text-kk-text-secondary">{{ __('kaskelas.settings.account_log_empty') }}</p>
                            @else
                                <div class="divide-y divide-kk-border/50 rounded-lg border border-kk-border/70 bg-kk-bg-secondary/70">
                                    @foreach ($accountLogs as $accountLog)
                                        <div class="flex items-start justify-between gap-3 px-3 py-2.5">
                                            <div class="min-w-0">
                                                <p class="text-xs font-semibold text-kk-text">{{ $accountLog->summary }}</p>
                                                <p class="mt-0.5 break-all font-mono text-[10px] text-kk-text-muted">{{ $accountLog->action }}</p>
                                            </div>
                                            <time class="shrink-0 text-[11px] text-kk-text-secondary kk-tabular">
                                                {{ $accountLog->created_at?->translatedFormat('d M, H.i') }}
                                            </time>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </details>
                </div>
            </details>

            <details class="group overflow-hidden rounded-2xl border border-kk-border/70 bg-kk-card shadow-xs">
                <summary class="flex min-h-[76px] cursor-pointer list-none items-center gap-3 px-4 py-3.5 sm:px-5 [&::-webkit-details-marker]:hidden">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-kk-info/10 text-kk-info" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2m0 14v2M3 12h2m14 0h2M5.64 5.64l1.42 1.42m9.88 9.88l1.42 1.42m0-12.72l-1.42 1.42m-9.88 9.88l-1.42 1.42" />
                            <circle cx="12" cy="12" r="4" />
                        </svg>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block font-display text-base font-bold text-kk-text">{{ __('kaskelas.settings.preferences_heading') }}</span>
                        <span class="mt-0.5 block text-xs text-kk-text-secondary">{{ __('kaskelas.settings.preferences_summary') }}</span>
                    </span>
                    <svg class="h-4 w-4 shrink-0 text-kk-text-muted transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.22 7.22a.75.75 0 011.06 0L10 10.94l3.72-3.72a.75.75 0 111.06 1.06l-4.25 4.25a.75.75 0 01-1.06 0L5.22 8.28a.75.75 0 010-1.06z" clip-rule="evenodd" />
                    </svg>
                </summary>

                <div class="space-y-2 border-t border-kk-border/70 bg-kk-bg-secondary/25 p-3 sm:p-4">
                    <details open class="group rounded-xl border border-kk-border/70 bg-kk-card">
                        <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-sm font-semibold text-kk-text [&::-webkit-details-marker]:hidden">
                            <span>{{ __('kaskelas.settings.categories.appearance') }}</span>
                            <svg class="h-4 w-4 shrink-0 text-kk-text-muted transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 7.22a.75.75 0 011.06 0L10 10.94l3.72-3.72a.75.75 0 111.06 1.06l-4.25 4.25a.75.75 0 01-1.06 0L5.22 8.28a.75.75 0 010-1.06z" clip-rule="evenodd" /></svg>
                        </summary>
                        <div class="space-y-3 border-t border-kk-border/60 p-4">
                            <p class="text-xs leading-relaxed text-kk-text-secondary">{{ __('kaskelas.settings.theme_desc') }}</p>
                            <x-ui.theme-toggle variant="segmented" />
                        </div>
                    </details>

                    <details class="group rounded-xl border border-kk-border/70 bg-kk-card">
                        <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-sm font-semibold text-kk-text [&::-webkit-details-marker]:hidden">
                            <span>{{ __('kaskelas.settings.categories.notifications') }}</span>
                            <svg class="h-4 w-4 shrink-0 text-kk-text-muted transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 7.22a.75.75 0 011.06 0L10 10.94l3.72-3.72a.75.75 0 111.06 1.06l-4.25 4.25a.75.75 0 01-1.06 0L5.22 8.28a.75.75 0 010-1.06z" clip-rule="evenodd" /></svg>
                        </summary>
                        <div class="space-y-3 border-t border-kk-border/60 p-4">
                            <x-ui.alert variant="info">
                                {{ __('kaskelas.settings.notif_mvp_notice') }}
                            </x-ui.alert>
                            <p class="text-xs leading-relaxed text-kk-text-secondary">{{ __('kaskelas.settings.unsupported_notifications') }}</p>

                            <form method="POST" action="{{ route('settings.preferences.update') }}" class="space-y-2.5">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="section" value="notifications">

                                @foreach ([
                                    'group_messages' => ['label' => __('kaskelas.settings.notif_group_messages'), 'desc' => __('kaskelas.settings.notif_group_messages_desc')],
                                    'invitations' => ['label' => __('kaskelas.settings.notif_invitations'), 'desc' => __('kaskelas.settings.notif_invitations_desc')],
                                    'transaction_updates' => ['label' => __('kaskelas.settings.notif_transactions'), 'desc' => __('kaskelas.settings.notif_transactions_desc')],
                                    'community_updates' => ['label' => __('kaskelas.settings.notif_community'), 'desc' => __('kaskelas.settings.notif_community_desc')],
                                ] as $key => $meta)
                                    <label class="flex min-h-[52px] cursor-pointer items-center justify-between gap-3 rounded-lg bg-kk-bg-secondary px-3 py-2.5">
                                        <span class="min-w-0">
                                            <span class="block text-xs font-semibold text-kk-text">{{ $meta['label'] }}</span>
                                            <span class="mt-0.5 block text-[11px] text-kk-text-secondary">{{ $meta['desc'] }}</span>
                                        </span>
                                        <input
                                            type="checkbox"
                                            name="{{ $key }}"
                                            value="1"
                                            @checked($notifications[$key] ?? false)
                                            class="peer sr-only"
                                        >
                                        <span aria-hidden="true" class="relative h-6 w-11 shrink-0 rounded-full bg-kk-border transition-colors before:absolute before:left-1 before:top-1 before:h-4 before:w-4 before:rounded-full before:bg-white before:transition-transform before:content-[''] peer-checked:bg-kk-accent peer-checked:before:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-kk-accent"></span>
                                    </label>
                                @endforeach

                                <x-ui.button type="submit" variant="secondary" :full-width="true">
                                    {{ __('kaskelas.settings.save_notif') }}
                                </x-ui.button>
                            </form>
                        </div>
                    </details>

                    <details class="group rounded-xl border border-kk-border/70 bg-kk-card">
                        <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-sm font-semibold text-kk-text [&::-webkit-details-marker]:hidden">
                            <span>{{ __('kaskelas.settings.categories.accessibility') }}</span>
                            <svg class="h-4 w-4 shrink-0 text-kk-text-muted transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 7.22a.75.75 0 011.06 0L10 10.94l3.72-3.72a.75.75 0 111.06 1.06l-4.25 4.25a.75.75 0 01-1.06 0L5.22 8.28a.75.75 0 010-1.06z" clip-rule="evenodd" /></svg>
                        </summary>
                        <div class="space-y-3 border-t border-kk-border/60 p-4">
                            <section aria-label="{{ __('kaskelas.settings.preview_label') }}" class="rounded-xl border border-kk-border/70 bg-kk-bg-secondary p-3.5">
                                <p class="text-[11px] font-semibold text-kk-text-secondary">{{ __('kaskelas.settings.preview_label') }}</p>
                                <p class="mt-1 font-display text-lg font-bold text-kk-income">Rp 350.000</p>
                                <p class="mt-0.5 text-[11px] text-kk-text-secondary">
                                    {!! __('kaskelas.settings.preview_scale', [
                                        'scale' => '<strong class="text-kk-text">' . e(strtoupper($accessibility['text_scale'] ?? 'normal')) . '</strong>',
                                        'contrast' => ($accessibility['high_contrast'] ?? false) ? __('kaskelas.settings.contrast_high') : __('kaskelas.settings.contrast_standard'),
                                    ]) !!}
                                </p>
                            </section>

                            <form method="POST" action="{{ route('settings.preferences.update') }}" class="space-y-3">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="section" value="accessibility">

                                <x-ui.select
                                    :label="__('kaskelas.settings.text_scale_label')"
                                    name="text_scale"
                                    id="a11y-text-scale"
                                    onchange="document.documentElement.dataset.textScale = this.value"
                                    :options="[
                                        'small' => __('kaskelas.settings.scale_small'),
                                        'normal' => __('kaskelas.settings.scale_normal'),
                                        'large' => __('kaskelas.settings.scale_large'),
                                    ]"
                                />
                                <script>
                                    (function () {
                                        var select = document.getElementById('a11y-text-scale');
                                        if (select) select.value = @json($accessibility['text_scale'] ?? 'normal');
                                    })();
                                </script>

                                <label class="flex min-h-[48px] cursor-pointer items-center justify-between gap-3 rounded-lg bg-kk-bg-secondary px-3 py-2.5">
                                    <span class="text-xs font-semibold text-kk-text">{{ __('kaskelas.settings.high_contrast_label') }}</span>
                                    <input type="checkbox" name="high_contrast" value="1" onchange="document.documentElement.dataset.highContrast = this.checked ? 'true' : 'false'" @checked($accessibility['high_contrast'] ?? false) class="peer sr-only">
                                    <span aria-hidden="true" class="relative h-6 w-11 shrink-0 rounded-full bg-kk-border transition-colors before:absolute before:left-1 before:top-1 before:h-4 before:w-4 before:rounded-full before:bg-white before:transition-transform before:content-[''] peer-checked:bg-kk-accent peer-checked:before:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-kk-accent"></span>
                                </label>
                                <label class="flex min-h-[48px] cursor-pointer items-center justify-between gap-3 rounded-lg bg-kk-bg-secondary px-3 py-2.5">
                                    <span class="text-xs font-semibold text-kk-text">{{ __('kaskelas.settings.reduce_motion_label') }}</span>
                                    <input type="checkbox" name="reduce_motion" value="1" onchange="document.documentElement.dataset.reduceMotion = this.checked ? 'true' : 'false'" @checked($accessibility['reduce_motion'] ?? false) class="peer sr-only">
                                    <span aria-hidden="true" class="relative h-6 w-11 shrink-0 rounded-full bg-kk-border transition-colors before:absolute before:left-1 before:top-1 before:h-4 before:w-4 before:rounded-full before:bg-white before:transition-transform before:content-[''] peer-checked:bg-kk-accent peer-checked:before:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-kk-accent"></span>
                                </label>
                                <x-ui.button type="submit" variant="secondary" :full-width="true">
                                    {{ __('kaskelas.settings.save_a11y') }}
                                </x-ui.button>
                            </form>
                        </div>
                    </details>

                    <details class="group rounded-xl border border-kk-border/70 bg-kk-card">
                        <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-sm font-semibold text-kk-text [&::-webkit-details-marker]:hidden">
                            <span>{{ __('kaskelas.settings.categories.language') }}</span>
                            <svg class="h-4 w-4 shrink-0 text-kk-text-muted transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 7.22a.75.75 0 011.06 0L10 10.94l3.72-3.72a.75.75 0 111.06 1.06l-4.25 4.25a.75.75 0 01-1.06 0L5.22 8.28a.75.75 0 010-1.06z" clip-rule="evenodd" /></svg>
                        </summary>
                        <div class="border-t border-kk-border/60 p-4">
                            <form method="POST" action="{{ route('settings.preferences.update') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="section" value="language">
                                <div class="min-w-0 flex-1">
                                    <x-ui.select
                                        :label="__('kaskelas.settings.interface_lang')"
                                        name="locale"
                                        :options="[
                                            'id' => 'Bahasa Indonesia (Default)',
                                            'en' => 'English',
                                        ]"
                                    />
                                </div>
                                <script>
                                    (function () {
                                        var select = document.currentScript.previousElementSibling.querySelector('select');
                                        if (select) select.value = @json($user->locale ?? 'id');
                                    })();
                                </script>
                                <x-ui.button type="submit" variant="secondary" size="md">
                                    {{ __('kaskelas.settings.save_lang') }}
                                </x-ui.button>
                            </form>
                        </div>
                    </details>
                </div>
            </details>

            <details class="group overflow-hidden rounded-2xl border border-kk-border/70 bg-kk-card shadow-xs">
                <summary class="flex min-h-[76px] cursor-pointer list-none items-center gap-3 px-4 py-3.5 sm:px-5 [&::-webkit-details-marker]:hidden">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-kk-income-soft text-kk-income" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <circle cx="12" cy="12" r="9" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 9a2.5 2.5 0 014.85.8c0 1.7-2.35 2.05-2.35 3.7m0 3h.01" />
                        </svg>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block font-display text-base font-bold text-kk-text">{{ __('kaskelas.settings.information_heading') }}</span>
                        <span class="mt-0.5 block text-xs text-kk-text-secondary">{{ __('kaskelas.settings.information_summary') }}</span>
                    </span>
                    <svg class="h-4 w-4 shrink-0 text-kk-text-muted transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 7.22a.75.75 0 011.06 0L10 10.94l3.72-3.72a.75.75 0 111.06 1.06l-4.25 4.25a.75.75 0 01-1.06 0L5.22 8.28a.75.75 0 010-1.06z" clip-rule="evenodd" /></svg>
                </summary>
                <div class="space-y-2 border-t border-kk-border/70 bg-kk-bg-secondary/25 p-3 sm:p-4">
                    <section class="flex items-center gap-3 rounded-xl border border-kk-border/70 bg-kk-card p-4">
                        <img src="{{ asset('images/logo.png') }}" alt="{{ __('kaskelas.settings.brand_name') }}" class="h-12 w-12 shrink-0 object-contain">
                        <div class="min-w-0">
                            <h2 class="font-display text-base font-bold text-kk-text">{{ __('kaskelas.settings.brand_name') }}</h2>
                            <p class="mt-0.5 text-xs leading-relaxed text-kk-text-secondary">{{ __('kaskelas.settings.app_description') }}</p>
                        </div>
                    </section>
                    <div class="grid gap-2 sm:grid-cols-2">
                        <p class="rounded-lg border border-kk-border/70 bg-kk-card px-3 py-2.5 text-xs text-kk-text-secondary">
                            <span class="font-semibold text-kk-text">{{ __('kaskelas.settings.app_version') }}:</span>
                            <span class="font-medium text-kk-text">1.0</span>
                        </p>
                        <p class="rounded-lg border border-kk-border/70 bg-kk-card px-3 py-2.5 text-xs text-kk-text-secondary">
                            <span class="font-semibold text-kk-text">{{ __('kaskelas.settings.developer_label') }}:</span>
                            {{ __('kaskelas.settings.developer_unavailable') }}
                        </p>
                    </div>

                    <details class="group rounded-xl border border-kk-border/70 bg-kk-card">
                        <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-sm font-semibold text-kk-text [&::-webkit-details-marker]:hidden">
                            <span>{{ __('kaskelas.settings.terms_summary') }}</span>
                            <svg class="h-4 w-4 shrink-0 text-kk-text-muted transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 7.22a.75.75 0 011.06 0L10 10.94l3.72-3.72a.75.75 0 111.06 1.06l-4.25 4.25a.75.75 0 01-1.06 0L5.22 8.28a.75.75 0 010-1.06z" clip-rule="evenodd" /></svg>
                        </summary>
                        <div class="space-y-2 border-t border-kk-border/60 p-4">
                            <p class="text-xs leading-relaxed text-kk-text-secondary">{{ __('kaskelas.settings.terms_body') }}</p>
                            <p class="text-[11px] leading-relaxed text-kk-text-muted">{{ __('kaskelas.settings.policy_unavailable') }}</p>
                        </div>
                    </details>
                    <details class="group rounded-xl border border-kk-border/70 bg-kk-card">
                        <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-sm font-semibold text-kk-text [&::-webkit-details-marker]:hidden">
                            <span>{{ __('kaskelas.settings.faq_1_q') }}</span>
                            <svg class="h-4 w-4 shrink-0 text-kk-text-muted transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 7.22a.75.75 0 011.06 0L10 10.94l3.72-3.72a.75.75 0 111.06 1.06l-4.25 4.25a.75.75 0 01-1.06 0L5.22 8.28a.75.75 0 010-1.06z" clip-rule="evenodd" /></svg>
                        </summary>
                        <p class="border-t border-kk-border/60 px-4 py-3 text-xs leading-relaxed text-kk-text-secondary">{{ __('kaskelas.settings.faq_1_a') }}</p>
                    </details>
                    <details class="group rounded-xl border border-kk-border/70 bg-kk-card">
                        <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-sm font-semibold text-kk-text [&::-webkit-details-marker]:hidden">
                            <span>{{ __('kaskelas.settings.faq_2_q') }}</span>
                            <svg class="h-4 w-4 shrink-0 text-kk-text-muted transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 7.22a.75.75 0 011.06 0L10 10.94l3.72-3.72a.75.75 0 111.06 1.06l-4.25 4.25a.75.75 0 01-1.06 0L5.22 8.28a.75.75 0 010-1.06z" clip-rule="evenodd" /></svg>
                        </summary>
                        <p class="border-t border-kk-border/60 px-4 py-3 text-xs leading-relaxed text-kk-text-secondary">{{ __('kaskelas.settings.faq_2_a') }}</p>
                    </details>
                </div>
            </details>

            <div
                x-data="{
                    loggingOut: false,
                    logoutError: '',
                    loginUrl: @js(route('login')),
                    fallbackError: @js(__('kaskelas.settings.logout_error')),
                    init() {
                        window.addEventListener('pageshow', () => {
                            this.loggingOut = false;
                            this.logoutError = '';
                        });
                    },
                    openLogoutModal() {
                        this.loggingOut = false;
                        this.logoutError = '';
                        window.dispatchEvent(new CustomEvent('open-modal', { detail: 'confirm-logout-modal' }));
                    },
                    cleanupClientState() {
                        try {
                            sessionStorage.clear();
                        } catch (e) {}

                        try {
                            Object.keys(localStorage).forEach((key) => {
                                if (key !== 'kaskelas_theme' && key.toLowerCase().includes('kaskelas')) {
                                    localStorage.removeItem(key);
                                }
                            });
                        } catch (e) {}

                        window.dispatchEvent(new CustomEvent('kaskelas:logout'));
                        window.dispatchEvent(new CustomEvent('kk-close-popups', { detail: 'logout' }));
                    },
                    async submitLogout(event) {
                        if (this.loggingOut) {
                            return;
                        }

                        const form = event?.target || document.getElementById('settings-logout-form');
                        if (!form) {
                            window.location.replace(this.loginUrl);
                            return;
                        }

                        this.loggingOut = true;
                        this.logoutError = '';

                        const controller = new AbortController();
                        const timeoutId = setTimeout(() => controller.abort(), 12000);

                        try {
                            const csrfToken = form.querySelector('input[name=_token]')?.value
                                || document.querySelector('meta[name=csrf-token]')?.getAttribute('content')
                                || '';

                            const response = await fetch(form.action, {
                                method: 'POST',
                                credentials: 'same-origin',
                                signal: controller.signal,
                                headers: {
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'X-CSRF-TOKEN': csrfToken,
                                },
                                body: new FormData(form),
                            });

                            if (response.ok || response.status === 401 || response.status === 419 || response.redirected) {
                                this.cleanupClientState();
                                let redirectUrl = this.loginUrl;
                                if (response.ok) {
                                    try {
                                        const data = await response.json();
                                        if (data && typeof data.redirect === 'string' && data.redirect.length > 0) {
                                            redirectUrl = data.redirect;
                                        }
                                    } catch (e) {}
                                } else if (response.redirected && response.url) {
                                    redirectUrl = response.url;
                                }
                                window.location.replace(redirectUrl);
                                return;
                            }

                            this.logoutError = this.fallbackError;
                            this.loggingOut = false;
                        } catch (error) {
                            this.logoutError = this.fallbackError;
                            this.loggingOut = false;
                        } finally {
                            clearTimeout(timeoutId);
                        }
                    },
                }"
            >
                <section class="flex flex-col gap-3 rounded-2xl border border-kk-expense/25 bg-kk-expense-soft/40 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-kk-text">{{ __('kaskelas.settings.categories.logout') }}</h2>
                        <p class="mt-0.5 text-xs text-kk-text-secondary">{{ __('kaskelas.settings.logout_modal_sub') }}</p>
                    </div>
                    <x-ui.button
                        variant="danger"
                        @click="openLogoutModal()"
                        ::disabled="loggingOut"
                        class="shrink-0"
                    >
                        {{ __('kaskelas.actions.logout') }}
                    </x-ui.button>
                </section>

                <form
                    id="settings-logout-form"
                    method="POST"
                    action="{{ route('logout') }}"
                    @submit.prevent="submitLogout($event)"
                    class="hidden"
                >
                    @csrf
                </form>

                <x-ui.modal name="confirm-logout-modal" :title="__('kaskelas.settings.logout_modal_title')" :subtitle="__('kaskelas.settings.logout_modal_sub')" body-class="p-0">
                    <div x-cloak x-show="logoutError !== ''" class="px-4 py-3">
                        <div
                            role="alert"
                            class="rounded-xl border border-kk-expense/35 bg-kk-expense-soft px-3 py-2 text-xs font-medium text-kk-expense"
                            x-text="logoutError"
                        ></div>
                    </div>

                    <x-slot:footer>
                        <div class="grid grid-cols-2 gap-2">
                            <x-ui.button
                                variant="secondary"
                                ::disabled="loggingOut"
                                @click="logoutError = ''; $dispatch('close-modal', 'confirm-logout-modal')"
                            >
                                {{ __('kaskelas.actions.cancel') }}
                            </x-ui.button>
                            <x-ui.button
                                type="submit"
                                form="settings-logout-form"
                                variant="danger"
                                :full-width="true"
                                ::disabled="loggingOut"
                            >
                                <span x-show="!loggingOut">{{ __('kaskelas.settings.logout_confirm') }}</span>
                                <span x-cloak x-show="loggingOut">{{ __('kaskelas.settings.logout_processing') }}</span>
                            </x-ui.button>
                        </div>
                    </x-slot:footer>
                </x-ui.modal>
            </div>
        </main>
    </x-app-shell>
</x-layouts.app>
