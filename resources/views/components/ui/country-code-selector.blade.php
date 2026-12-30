@props([
    'label' => 'Nomor WhatsApp / HP',
    'isoName' => 'country_iso',
    'countryName' => 'country_code',
    'phoneName' => 'phone',
    'defaultIso' => 'ID',
    'initialPhone' => '',
    'error' => null,
    'hint' => 'Nomor otomatis dinormalisasi ke format standar E.164.',
    'showPreview' => true,
    'required' => false,
])

@php
    $countries = \App\Support\CountryCodes::all();
    $selectedIso = old($isoName, $defaultIso);
    $defaultCountry = \App\Support\CountryCodes::findByIso($selectedIso);
    $phoneValue = old($phoneName, $initialPhone);
    $uid = 'ccs-' . uniqid();
@endphp

<div
    x-data="{
        open: false,
        search: '',
        countries: @js($countries),
        selected: @js($defaultCountry),
        nationalPhone: @js($phoneValue),
        get filteredCountries() {
            const q = this.search.trim().toLowerCase();
            if (!q) return this.countries;
            return this.countries.filter(c =>
                c.name.toLowerCase().includes(q) ||
                c.name_en.toLowerCase().includes(q) ||
                c.code.toLowerCase().includes(q) ||
                c.dial_code.includes(q)
            );
        },
        get e164Preview() {
            const trimmed = (this.nationalPhone || '').trim();
            if (!trimmed) return '';
            if (trimmed.startsWith('+')) {
                const full = trimmed.replace(/\D+/g, '');
                return full ? ('+' + full) : '';
            }
            let digits = trimmed.replace(/\D+/g, '');
            if (!digits) return '';
            if (digits.startsWith('00')) {
                const intl = digits.slice(2);
                return intl ? ('+' + intl) : '';
            }
            if (digits.startsWith('0')) {
                digits = digits.replace(/^0+/, '');
            }
            const dialDigits = this.selected.dial_code.replace(/\D+/g, '');
            if (dialDigits && digits.startsWith(dialDigits) && digits.length > dialDigits.length + 4) {
                digits = digits.slice(dialDigits.length);
            }
            return digits ? (this.selected.dial_code + digits) : '';
        },
        choose(country) {
            this.selected = country;
            this.open = false;
            this.search = '';
        }
    }"
    x-on:keydown.escape.window="if (open) open = false"
    class="w-full min-w-0 space-y-1.5"
>
    @if ($label)
        <label for="{{ $uid }}-phone" class="block text-xs font-semibold text-kk-text-secondary">
            {{ $label }}
            @if ($required)
                <span class="text-kk-expense" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <input type="hidden" name="{{ $isoName }}" :value="selected.code">
    <input type="hidden" name="{{ $countryName }}" :value="selected.dial_code">
    <input type="hidden" name="{{ $phoneName }}_e164" :value="e164Preview">

    <div class="flex min-h-[44px] w-full items-stretch overflow-hidden rounded-xl border bg-kk-input transition-colors {{ filled($error) ? 'border-kk-expense focus-within:border-kk-expense focus-within:ring-1 focus-within:ring-kk-expense' : 'border-kk-border focus-within:border-kk-accent focus-within:ring-1 focus-within:ring-kk-accent' }}">
        <button
            type="button"
            @click="open = true"
            aria-haspopup="dialog"
            :aria-expanded="open"
            class="flex min-h-[44px] shrink-0 items-center gap-1.5 border-r border-kk-border/80 bg-kk-input px-3 text-sm font-semibold text-kk-text hover:bg-kk-elevated focus-visible:outline-2 focus-visible:outline-kk-accent cursor-pointer transition-colors"
        >
            <span x-text="selected.flag" class="text-base leading-none" aria-hidden="true"></span>
            <span x-text="selected.code" class="text-[11px] font-bold text-kk-text-secondary"></span>
            <span x-text="selected.dial_code" class="font-mono kk-tabular text-sm font-medium text-kk-text"></span>
            <svg class="h-4 w-4 text-kk-text-secondary" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
            </svg>
        </button>

        <input
            id="{{ $uid }}-phone"
            name="{{ $phoneName }}"
            type="tel"
            inputmode="tel"
            autocomplete="tel-national"
            x-model="nationalPhone"
            :placeholder="selected.example"
            @if($required) required @endif
            class="min-w-0 flex-1 border-0 bg-transparent px-3 py-2.5 font-mono text-sm text-kk-text placeholder:text-kk-text-muted focus:outline-none focus:ring-0 kk-tabular"
        >
    </div>

    @if (filled($error) || $hint || $showPreview)
        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
            @if (filled($error))
                <span class="font-medium text-kk-expense">{{ $error }}</span>
            @elseif ($hint)
                <span class="text-kk-text-muted">{{ $hint }}</span>
            @endif

            @if ($showPreview)
                <span x-show="e164Preview" x-cloak class="kk-tabular rounded-md bg-kk-accent-soft px-2 py-0.5 text-[11px] font-semibold text-kk-accent">
                    E.164: <span x-text="e164Preview"></span>
                </span>
            @endif
        </div>
    @endif

    {{-- Searchable Centered Country Modal (teleported to body) --}}
    <template x-teleport="body">
        <div
            x-show="open"
            x-cloak
            class="fixed inset-0 z-[95] flex items-center justify-center p-3 sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-label="{{ __('kaskelas.country.select_title') }}"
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
                class="relative z-10 flex max-h-[80dvh] w-full max-w-[350px] sm:max-w-[390px] flex-col overflow-hidden rounded-2xl border border-kk-border bg-kk-card text-kk-text kk-elevated-shadow"
            >
                <div class="border-b border-kk-border px-4 py-3 space-y-2.5">
                    <div class="flex items-center justify-between gap-2.5">
                        <div>
                            <h3 class="text-sm font-bold text-kk-text">{{ __('kaskelas.country.select_title') }}</h3>
                            <p class="text-xs text-kk-text-secondary">{{ __('kaskelas.country.search_ph') }}</p>
                        </div>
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

                    <div class="flex min-h-[40px] items-center gap-2 rounded-xl border border-kk-border bg-kk-input px-3 focus-within:border-kk-accent">
                        <svg class="h-4 w-4 shrink-0 text-kk-text-muted" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd" />
                        </svg>
                        <input
                            type="search"
                            x-model="search"
                            placeholder="{{ __('kaskelas.country.search_ph') }}"
                            class="w-full min-w-0 bg-transparent py-1.5 text-sm text-kk-text placeholder:text-kk-text-muted focus:outline-none"
                        >
                    </div>
                </div>

                <div class="kk-scroll-thin flex-1 overflow-y-auto p-2">
                    <template x-for="country in filteredCountries" :key="country.code">
                        <button
                            type="button"
                            @click="choose(country)"
                            :class="selected.code === country.code ? 'bg-kk-accent-soft text-kk-accent' : 'text-kk-text hover:bg-kk-elevated'"
                            class="kk-interactive flex min-h-[44px] w-full items-center justify-between gap-3 rounded-xl px-3 py-2 text-left cursor-pointer"
                        >
                            <div class="flex min-w-0 items-center gap-3">
                                <span x-text="country.flag" class="text-lg leading-none shrink-0" aria-hidden="true"></span>
                                <div class="min-w-0">
                                    <p x-text="country.name" class="truncate text-sm font-semibold"></p>
                                    <p class="text-[11px] text-kk-text-muted" x-text="country.name_en + ' (' + country.code + ')'"></p>
                                </div>
                            </div>
                            <span x-text="country.dial_code" class="kk-tabular shrink-0 text-sm font-bold"></span>
                        </button>
                    </template>

                    <div x-show="filteredCountries.length === 0" class="px-4 py-8 text-center text-xs text-kk-text-secondary">
                        {{ __('kaskelas.country.empty') }}
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
