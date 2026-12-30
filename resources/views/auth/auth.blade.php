@php
    $activeMode = old('form_mode', $initialMode ?? 'login');
    $isRegister = $activeMode === 'register';
    $phoneError = $errors->first('phone_e164') ?: $errors->first('phone');
@endphp

<x-layouts.app title="{{ $isRegister ? __('kaskelas.auth.register_tab') : __('kaskelas.auth.login_tab') }} — {{ __('kaskelas.app_name') }}">
    <div
        x-data="{
            mode: @js($activeMode),
            submitting: false,
            showLoginPassword: false,
            showRegPassword: false,
            showRegConfirm: false,
            switchMode(next) {
                this.mode = next;
                const url = next === 'register' ? '{{ route('register') }}' : '{{ route('login') }}';
                if (window.history && window.history.replaceState) {
                    window.history.replaceState({}, '', url);
                }
            }
        }"
        class="kk-page-transition mx-auto flex min-h-dvh w-full max-w-md flex-col justify-between bg-kk-bg px-4 py-6"
    >
        <main class="flex flex-col gap-6 pt-2">
            {{-- Brand Header matching Stitch masuk_nomor_hp --}}
            <header class="flex flex-col gap-5">
                <div class="flex justify-center">
                    <img src="{{ asset('images/logo.png') }}" alt="{{ __('kaskelas.app_name') }}" class="h-24 w-24 shrink-0 object-contain" />
                </div>

                <div class="flex flex-col gap-1.5">
                    <h1
                        class="font-display text-[26px] font-bold leading-8 tracking-tight text-kk-text"
                        x-text="mode === 'register' ? @js(__('kaskelas.auth.register_heading')) : @js(__('kaskelas.auth.login_heading'))"
                    >
                        {{ $isRegister ? __('kaskelas.auth.register_heading') : __('kaskelas.auth.login_heading') }}
                    </h1>
                    <p class="text-sm leading-5 text-kk-text-secondary">
                        {{ __('kaskelas.auth.subtitle') }}
                    </p>
                </div>
            </header>

            {{-- Auth Form Card --}}
            <x-ui.card variant="default" padding="md" class="space-y-4">
                {{-- Mode Switcher (Masuk / Daftar) --}}
                <div role="tablist" aria-label="{{ __('kaskelas.auth.login_tab') }} / {{ __('kaskelas.auth.register_tab') }}" class="grid grid-cols-2 gap-1 rounded-xl border border-kk-border bg-kk-input p-1">
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="mode === 'login'"
                        @click="switchMode('login')"
                        :class="mode === 'login' ? 'bg-kk-accent text-kk-accent-contrast shadow-xs' : 'text-kk-text-secondary hover:text-kk-text'"
                        class="min-h-[40px] rounded-lg px-3 text-sm font-semibold transition-colors cursor-pointer"
                    >
                        {{ __('kaskelas.auth.login_tab') }}
                    </button>
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="mode === 'register'"
                        @click="switchMode('register')"
                        :class="mode === 'register' ? 'bg-kk-accent text-kk-accent-contrast shadow-xs' : 'text-kk-text-secondary hover:text-kk-text'"
                        class="min-h-[40px] rounded-lg px-3 text-sm font-semibold transition-colors cursor-pointer"
                    >
                        {{ __('kaskelas.auth.register_tab') }}
                    </button>
                </div>

                @if (session('status'))
                    <x-ui.alert variant="success" :dismissible="true">
                        {{ session('status') }}
                    </x-ui.alert>
                @endif

                {{-- LOGIN FORM --}}
                <form
                    x-show="mode === 'login'"
                    @if($isRegister) x-cloak @endif
                    method="POST"
                    action="{{ route('login.store') }}"
                    @submit="submitting = true"
                    class="space-y-3.5"
                >
                    @csrf
                    <input type="hidden" name="form_mode" value="login">

                    <x-ui.country-code-selector
                        :label="__('kaskelas.auth.phone_label')"
                        iso-name="country_iso"
                        country-name="country_code"
                        phone-name="phone"
                        default-iso="ID"
                        :error="$activeMode === 'login' ? $phoneError : null"
                        hint=""
                        :show-preview="false"
                        :required="true"
                    />

                    <div class="space-y-1.5">
                        <x-ui.input
                            :label="__('kaskelas.auth.password_label')"
                            name="password"
                            id="login-password"
                            ::type="showLoginPassword ? 'text' : 'password'"
                            autocomplete="current-password"
                            :placeholder="__('kaskelas.auth.password_placeholder')"
                            :error="$activeMode === 'login' ? $errors->first('password') : null"
                            :required="true"
                        >
                            <x-slot:trailing>
                                <button
                                    type="button"
                                    @click="showLoginPassword = !showLoginPassword"
                                    class="rounded-lg px-2 py-1 text-xs font-semibold text-kk-text-secondary hover:text-kk-text cursor-pointer"
                                    x-text="showLoginPassword ? @js(__('kaskelas.auth.hide')) : @js(__('kaskelas.auth.show'))"
                                ></button>
                            </x-slot:trailing>
                        </x-ui.input>

                        <div class="flex items-center justify-between pt-1">
                            <label class="inline-flex min-h-[36px] items-center gap-2 text-xs text-kk-text-secondary cursor-pointer">
                                <input
                                    type="checkbox"
                                    name="remember"
                                    value="1"
                                    class="h-4 w-4 rounded border-kk-border bg-kk-input text-kk-accent focus:ring-kk-accent"
                                >
                                <span>{{ __('kaskelas.auth.remember_me') }}</span>
                            </label>

                            <a href="{{ route('password.request') }}" class="text-xs font-semibold text-kk-accent hover:underline">
                                {{ __('kaskelas.auth.forgot_password') }}
                            </a>
                        </div>
                    </div>

                    <x-ui.button type="submit" variant="primary" :full-width="true" x-bind:disabled="submitting">
                        <span x-show="!submitting">{{ __('kaskelas.auth.continue') }}</span>
                        <span x-show="submitting" x-cloak>{{ __('kaskelas.auth.processing') }}</span>
                    </x-ui.button>

                    <p class="text-center text-xs text-kk-text-secondary">
                        {{ __('kaskelas.auth.no_account') }}
                        <button type="button" @click="switchMode('register')" class="font-semibold text-kk-accent hover:underline cursor-pointer">
                            {{ __('kaskelas.auth.register_now') }}
                        </button>
                    </p>
                </form>

                {{-- REGISTER FORM --}}
                <form
                    x-show="mode === 'register'"
                    @if(! $isRegister) x-cloak @endif
                    method="POST"
                    action="{{ route('register.store') }}"
                    @submit="submitting = true"
                    class="space-y-3.5"
                >
                    @csrf
                    <input type="hidden" name="form_mode" value="register">

                    @if ($activeMode === 'register' && $errors->has('phone_e164') && (str_contains($errors->first('phone_e164'), 'sudah terdaftar') || str_contains(strtolower($errors->first('phone_e164')), 'already registered')))
                        <x-ui.alert variant="warning" :title="__('kaskelas.auth.duplicate_phone_title')">
                            {{ $errors->first('phone_e164') }}
                            <button
                                type="button"
                                @click="switchMode('login')"
                                class="mt-1.5 block font-bold text-kk-accent underline cursor-pointer"
                            >
                                {{ __('kaskelas.auth.switch_to_login') }}
                            </button>
                        </x-ui.alert>
                    @endif

                    <x-ui.input
                        :label="__('kaskelas.auth.full_name')"
                        name="name"
                        id="register-name"
                        type="text"
                        autocomplete="name"
                        value="{{ $activeMode === 'register' ? old('name') : '' }}"
                        placeholder="Nadya Putri"
                        :error="$activeMode === 'register' ? $errors->first('name') : null"
                        :required="true"
                    />

                    <x-ui.input
                        :label="__('kaskelas.auth.email')"
                        name="email"
                        id="register-email"
                        type="email"
                        autocomplete="email"
                        value="{{ $activeMode === 'register' ? old('email') : '' }}"
                        placeholder="nama@email.com"
                        :error="$activeMode === 'register' ? $errors->first('email') : null"
                        :required="true"
                    >
                        <x-slot:leading>
                            <svg class="h-4 w-4 text-kk-text-secondary" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path d="M3 4a2 2 0 00-2 2v1.161l8.441 4.221a1.25 1.25 0 001.118 0L19 7.162V6a2 2 0 00-2-2H3z" />
                                <path d="M19 8.839l-7.77 3.885a2.75 2.75 0 01-2.46 0L1 8.839V14a2 2 0 002 2h14a2 2 0 002-2V8.839z" />
                            </svg>
                        </x-slot:leading>
                    </x-ui.input>

                    <x-ui.country-code-selector
                        :label="__('kaskelas.auth.phone_label')"
                        iso-name="country_iso"
                        country-name="country_code"
                        phone-name="phone"
                        default-iso="ID"
                        :error="$activeMode === 'register' ? $phoneError : null"
                        :required="true"
                    />

                    <x-ui.input
                        :label="__('kaskelas.auth.password_label')"
                        name="password"
                        id="register-password"
                        ::type="showRegPassword ? 'text' : 'password'"
                        autocomplete="new-password"
                        :placeholder="__('kaskelas.auth.password_min_hint')"
                        :hint="__('kaskelas.auth.password_hint')"
                        :error="$activeMode === 'register' ? $errors->first('password') : null"
                        :required="true"
                    >
                        <x-slot:trailing>
                            <button
                                type="button"
                                @click="showRegPassword = !showRegPassword"
                                class="rounded-lg px-2 py-1 text-xs font-semibold text-kk-text-secondary hover:text-kk-text cursor-pointer"
                                x-text="showRegPassword ? @js(__('kaskelas.auth.hide')) : @js(__('kaskelas.auth.show'))"
                            ></button>
                        </x-slot:trailing>
                    </x-ui.input>

                    <x-ui.input
                        :label="__('kaskelas.auth.confirm_password')"
                        name="password_confirmation"
                        id="register-password-confirmation"
                        ::type="showRegConfirm ? 'text' : 'password'"
                        autocomplete="new-password"
                        :placeholder="__('kaskelas.auth.confirm_password_placeholder')"
                        :required="true"
                    >
                        <x-slot:trailing>
                            <button
                                type="button"
                                @click="showRegConfirm = !showRegConfirm"
                                class="rounded-lg px-2 py-1 text-xs font-semibold text-kk-text-secondary hover:text-kk-text cursor-pointer"
                                x-text="showRegConfirm ? @js(__('kaskelas.auth.hide')) : @js(__('kaskelas.auth.show'))"
                            ></button>
                        </x-slot:trailing>
                    </x-ui.input>

                    <x-ui.button type="submit" variant="primary" :full-width="true" x-bind:disabled="submitting">
                        <span x-show="!submitting">{{ __('kaskelas.auth.register_submit') }}</span>
                        <span x-show="submitting" x-cloak>{{ __('kaskelas.auth.registering') }}</span>
                    </x-ui.button>

                    <p class="text-center text-xs text-kk-text-secondary">
                        {{ __('kaskelas.auth.have_account') }}
                        <button type="button" @click="switchMode('login')" class="font-semibold text-kk-accent hover:underline cursor-pointer">
                            {{ __('kaskelas.auth.login_here') }}
                        </button>
                    </p>
                </form>
            </x-ui.card>
        </main>

        <footer class="pt-6 pb-2 text-center">
            <p class="text-xs leading-relaxed text-kk-text-secondary">
                {{ __('kaskelas.auth.legal_note') }}
            </p>
        </footer>
    </div>
</x-layouts.app>
