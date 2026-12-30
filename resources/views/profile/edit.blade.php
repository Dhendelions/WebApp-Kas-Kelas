@php
    $phoneError = $errors->first('phone_e164') ?: $errors->first('phone');
@endphp

<x-layouts.app title="{{ __('kaskelas.profile.title') }} — {{ __('kaskelas.app_name') }}">
    <x-app-shell active="settings">
        <x-ui.header title="{{ __('kaskelas.profile.title') }}" subtitle="{{ __('kaskelas.profile.subtitle') }}" back-href="{{ route('settings.index') }}" />

        <main class="kk-page-transition mx-auto w-full max-w-lg lg:max-w-none space-y-4 px-4 py-4">
            @if (session('status'))
                <x-ui.alert variant="success" :dismissible="true">
                    {{ session('status') }}
                </x-ui.alert>
            @endif

            {{-- Basic Profile Form: Avatar, Full Name, Email --}}
            <x-ui.card variant="default" padding="lg" class="space-y-4">
                <div class="flex items-center gap-3.5">
                    <x-ui.avatar :name="$user->name" :src="$user->avatarUrl()" size="lg" :accent-ring="true" class="shrink-0" />
                    <div class="min-w-0 flex-1 space-y-0.5 leading-tight">
                        <h2 class="truncate text-base font-bold text-kk-text">{{ $user->name }}</h2>
                        <p class="truncate text-xs text-kk-text-secondary">{{ $user->email }}</p>
                        <p class="kk-tabular truncate text-xs font-medium text-kk-accent">{{ $user->phone_e164 }}</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-4 border-t border-kk-border pt-4">
                    @csrf
                    @method('PUT')

                    <div class="space-y-1.5">
                        <label for="avatar-upload" class="block text-xs font-semibold text-kk-text-secondary">
                            {{ __('kaskelas.profile.avatar_label') }}
                        </label>
                        <input
                            id="avatar-upload"
                            name="avatar"
                            type="file"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            class="block w-full rounded-xl border border-kk-border bg-kk-input px-3 py-2 text-xs text-kk-text file:mr-3 file:rounded-lg file:border-0 file:bg-kk-accent-soft file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-kk-accent hover:file:bg-kk-accent/20"
                        >
                        <p class="text-[11px] text-kk-text-muted">{{ __('kaskelas.profile.avatar_hint') }}</p>
                        @if ($errors->has('avatar'))
                            <p class="text-xs font-medium text-kk-expense">{{ $errors->first('avatar') }}</p>
                        @endif

                        @if ($user->avatar_path)
                            <label class="inline-flex items-center gap-2 pt-1 text-xs text-kk-text-secondary cursor-pointer">
                                <input type="checkbox" name="remove_avatar" value="1" class="h-4 w-4 rounded border-kk-border bg-kk-input text-kk-accent">
                                <span>{{ __('kaskelas.profile.remove_avatar') }}</span>
                            </label>
                        @endif
                    </div>

                    <x-ui.input
                        :label="__('kaskelas.auth.full_name')"
                        name="name"
                        type="text"
                        value="{{ old('name', $user->name) }}"
                        :error="$errors->first('name')"
                        :required="true"
                    />

                    <x-ui.input
                        :label="__('kaskelas.auth.email')"
                        name="email"
                        type="email"
                        value="{{ old('email', $user->email) }}"
                        :error="$errors->first('email')"
                        :required="true"
                    />

                    <x-ui.button type="submit" variant="primary" :full-width="true">
                        {{ __('kaskelas.profile.save_profile') }}
                    </x-ui.button>
                </form>
            </x-ui.card>

            {{-- Separate Re-Authenticated Phone Change Section --}}
            <x-ui.card variant="default" padding="lg" class="space-y-4">
                <div class="space-y-1">
                    <h2 class="text-sm font-bold text-kk-text">{{ __('kaskelas.profile.phone_section_title') }}</h2>
                    <p class="text-xs text-kk-text-secondary">
                        <span class="kk-tabular font-semibold text-kk-text">{{ $user->phone_e164 }}</span> · {{ __('kaskelas.profile.phone_section_sub') }}
                    </p>
                </div>

                <form method="POST" action="{{ route('account.phone.update') }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <x-ui.country-code-selector
                        :label="__('kaskelas.profile.new_phone')"
                        iso-name="country_iso"
                        country-name="country_code"
                        phone-name="phone"
                        :default-iso="$user->country_iso ?? 'ID'"
                        :error="$phoneError"
                        :required="true"
                    />

                    <x-ui.input
                        :label="__('kaskelas.profile.current_password')"
                        name="current_password"
                        type="password"
                        autocomplete="current-password"
                        :placeholder="__('kaskelas.profile.current_password_ph')"
                        :error="$errors->first('current_password')"
                        :required="true"
                    />

                    <x-ui.button type="submit" variant="secondary" :full-width="true">
                        {{ __('kaskelas.profile.update_phone') }}
                    </x-ui.button>
                </form>
            </x-ui.card>
        </main>
    </x-app-shell>
</x-layouts.app>
