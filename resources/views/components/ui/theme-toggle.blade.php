@props([
    'variant' => 'icon',
])

@if ($variant === 'segmented')
    <div
        x-data="{
            mode: window.KasKelasTheme ? window.KasKelasTheme.getMode() : 'dark',
            set(next) {
                this.mode = next;
                window.KasKelasTheme?.setMode(next);
            }
        }"
        x-on:kaskelas:theme-changed.window="mode = $event.detail.mode"
        role="group"
        aria-label="{{ __('kaskelas.theme.label') }}"
        {{ $attributes->merge(['class' => 'grid grid-cols-3 gap-1 rounded-xl border border-kk-border bg-kk-bg-secondary p-1']) }}
    >
        @foreach (['light' => __('kaskelas.theme.light'), 'dark' => __('kaskelas.theme.dark'), 'system' => __('kaskelas.theme.system')] as $key => $text)
            <button
                type="button"
                @click="set('{{ $key }}')"
                :class="mode === '{{ $key }}' ? 'bg-kk-accent text-kk-accent-contrast shadow-xs' : 'text-kk-text-secondary hover:text-kk-text'"
                class="min-h-[38px] rounded-lg px-2.5 py-1.5 text-xs font-semibold transition-colors cursor-pointer"
            >
                {{ $text }}
            </button>
        @endforeach
    </div>
@else
    <button
        type="button"
        x-data="{
            resolved: document.documentElement.classList.contains('dark') ? 'dark' : 'light',
            toggle() {
                const state = window.KasKelasTheme?.toggle();
                if (state) this.resolved = state.resolved;
            }
        }"
        x-on:kaskelas:theme-changed.window="resolved = $event.detail.resolved"
        @click="toggle()"
        aria-label="{{ __('kaskelas.theme.toggle_aria') }}"
        title="{{ __('kaskelas.theme.toggle_aria') }}"
        {{ $attributes->merge([
            'class' => 'flex h-10 w-10 min-h-[40px] min-w-[40px] items-center justify-center rounded-xl border border-kk-border bg-kk-elevated text-kk-text-secondary hover:border-kk-accent/50 hover:text-kk-text transition-colors cursor-pointer focus-visible:outline-2 focus-visible:outline-kk-accent',
        ]) }}
    >
        <svg x-show="resolved === 'dark'" class="h-5 w-5 text-kk-warning" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <circle cx="12" cy="12" r="4" />
            <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41" />
        </svg>
        <svg x-show="resolved === 'light'" x-cloak class="h-5 w-5 text-kk-accent" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
        </svg>
    </button>
@endif
