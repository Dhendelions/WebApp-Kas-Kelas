<x-layouts.app title="{{ __('kaskelas.auth.reset_title') }} — {{ __('kaskelas.app_name') }}">
    <div class="kk-page-transition flex min-h-dvh flex-col bg-kk-bg">
        <header class="mx-auto flex w-full max-w-md items-center justify-between px-4 pt-4">
            <a href="{{ route('login') }}" class="inline-flex min-h-[40px] items-center gap-2 rounded-xl px-2 text-sm font-semibold text-kk-text-secondary hover:bg-kk-elevated hover:text-kk-text">
                <span>{{ __('kaskelas.auth.login_tab') }}</span>
            </a>
        </header>

        <main class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center px-4 py-6">
            <x-ui.card variant="default" padding="lg" class="space-y-4">
                <div class="space-y-1">
                    <h1 class="text-lg font-bold text-kk-text">{{ __('kaskelas.auth.reset_title') }}</h1>
                    <p class="text-xs leading-relaxed text-kk-text-secondary">
                        {{ __('kaskelas.auth.reset_desc') }}
                    </p>
                </div>

                <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="token" value="{{ $request->route('token') }}">

                    <x-ui.input
                        :label="__('kaskelas.auth.email')"
                        name="email"
                        type="email"
                        autocomplete="email"
                        value="{{ old('email', $request->email) }}"
                        :error="$errors->first('email')"
                        :required="true"
                    />

                    <x-ui.input
                        :label="__('kaskelas.auth.new_password')"
                        name="password"
                        type="password"
                        autocomplete="new-password"
                        :placeholder="__('kaskelas.auth.password_min_hint')"
                        :error="$errors->first('password')"
                        :required="true"
                    />

                    <x-ui.input
                        :label="__('kaskelas.auth.confirm_new_password')"
                        name="password_confirmation"
                        type="password"
                        autocomplete="new-password"
                        :placeholder="__('kaskelas.auth.confirm_password_placeholder')"
                        :required="true"
                    />

                    <x-ui.button type="submit" variant="primary" :full-width="true">
                        {{ __('kaskelas.auth.save_new_password') }}
                    </x-ui.button>
                </form>
            </x-ui.card>
        </main>
    </div>
</x-layouts.app>
