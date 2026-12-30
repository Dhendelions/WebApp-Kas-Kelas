@php
    $phoneError = $errors->first('phone_e164') ?: $errors->first('phone');
@endphp

<x-layouts.app title="{{ __('kaskelas.profile.change_phone_title') }} — {{ __('kaskelas.app_name') }}">
    <x-app-shell active="settings">
        <x-ui.header title="{{ __('kaskelas.profile.change_phone_title') }}" subtitle="{{ __('kaskelas.profile.change_phone_sub') }}" back-href="{{ route('settings.index') }}" />

        <main class="kk-page-transition mx-auto w-full max-w-lg lg:max-w-none space-y-4 px-4 py-5">
            @if (session('status'))
                <x-ui.alert variant="success" :dismissible="true">
                    {{ session('status') }}
                </x-ui.alert>
            @endif

            <x-ui.card variant="default" padding="lg" class="space-y-4">
                <div class="rounded-xl border border-kk-border bg-kk-bg-secondary p-3">
                    <p class="text-[11px] font-semibold text-kk-text-secondary">{{ __('kaskelas.profile.current_phone') }}</p>
                    <p class="kk-tabular mt-0.5 text-sm font-bold text-kk-text">{{ $user->phone_e164 }}</p>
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
                        :hint="__('kaskelas.profile.current_password_hint')"
                        :error="$errors->first('current_password')"
                        :required="true"
                    />

                    <x-ui.button type="submit" variant="primary" :full-width="true">
                        {{ __('kaskelas.profile.save_new_phone') }}
                    </x-ui.button>
                </form>
            </x-ui.card>
        </main>
    </x-app-shell>
</x-layouts.app>
