<x-layouts.app title="{{ __('kaskelas.auth.forgot_title') }} — {{ __('kaskelas.app_name') }}">
    <div class="kk-page-transition flex min-h-dvh flex-col bg-kk-bg">
        <header class="mx-auto flex w-full max-w-md items-center justify-between px-4 pt-4">
            <a href="{{ route('login') }}" class="inline-flex min-h-[40px] items-center gap-2 rounded-xl px-2 text-sm font-semibold text-kk-text-secondary hover:bg-kk-elevated hover:text-kk-text">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M17 10a.75.75 0 01-.75.75H5.612l4.158 3.96a.75.75 0 11-1.04 1.08l-5.5-5.25a.75.75 0 010-1.08l5.5-5.25a.75.75 0 111.04 1.08L5.612 9.25H16.25A.75.75 0 0117 10z" clip-rule="evenodd" />
                </svg>
                <span>{{ __('kaskelas.actions.back_to_login') }}</span>
            </a>
        </header>

        <main class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center px-4 py-6">
            <x-ui.card variant="default" padding="lg" class="space-y-4">
                <div class="space-y-1">
                    <h1 class="text-lg font-bold text-kk-text">{{ __('kaskelas.auth.forgot_heading') }}</h1>
                    <p class="text-xs leading-relaxed text-kk-text-secondary">
                        {{ __('kaskelas.auth.forgot_desc') }}
                    </p>
                </div>

                @if (session('status'))
                    <x-ui.alert variant="success">
                        {{ session('status') }}
                    </x-ui.alert>
                @endif

                <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
                    @csrf

                    <x-ui.input
                        :label="__('kaskelas.auth.registered_email')"
                        name="email"
                        type="email"
                        autocomplete="email"
                        value="{{ old('email') }}"
                        placeholder="nama@email.com"
                        :error="$errors->first('email')"
                        :required="true"
                    />

                    <x-ui.button type="submit" variant="primary" :full-width="true">
                        {{ __('kaskelas.auth.send_reset_link') }}
                    </x-ui.button>
                </form>
            </x-ui.card>
        </main>
    </div>
</x-layouts.app>
