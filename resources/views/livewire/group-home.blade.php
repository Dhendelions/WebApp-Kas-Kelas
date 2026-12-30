<div
    x-data="{
        showSearch: $wire.entangle('showSearch'),
        query: '',
        init() {
            this.query = this.$wire.search ?? '';
        },
        toggleSearch() {
            this.showSearch = !this.showSearch;
            if (this.showSearch) {
                this.$nextTick(() => this.$refs.groupSearchInput?.focus());
            }
        },
        closeSearch() {
            if (this.showSearch) {
                this.showSearch = false;
            }
        },
        clearSearch() {
            this.query = '';
            if (this.$refs.groupSearchInput) {
                this.$refs.groupSearchInput.value = '';
                this.$refs.groupSearchInput.focus();
            }
            this.$wire.set('search', '');
        },
    }"
    @kk-close-popups.window="closeSearch()"
    @open-modal.window="closeSearch()"
>
    <x-ui.header
        title="{{ __('kaskelas.app_name') }}"
        title-class="text-lg sm:text-xl font-bold tracking-tight"
        subtitle="{{ __('kaskelas.settings.app_description') }}"
        subtitle-class="line-clamp-2 text-[11px] font-medium leading-tight text-kk-text-secondary"
        :split-brand="true"
        :full-width="true"
        :show-profile="true"
    >
        <x-slot:actions>
            <button
                type="button"
                @click="toggleSearch()"
                :aria-expanded="showSearch.toString()"
                aria-label="{{ __('kaskelas.home.search_aria') }}"
                class="kk-interactive flex h-9 w-9 min-h-[36px] min-w-[36px] items-center justify-center rounded-full border border-kk-border bg-kk-elevated text-kk-text-secondary hover:border-kk-accent/50 hover:text-kk-text cursor-pointer"
            >
                <svg class="h-4.5 w-4.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd" />
                </svg>
            </button>
        </x-slot:actions>
    </x-ui.header>

    <x-app-shell active="home">
        <main class="kk-page-transition mx-auto w-full max-w-lg lg:max-w-none space-y-3.5 py-3.5 lg:px-4">
            {{-- Group Search Bar --}}
            <div x-show="showSearch" x-cloak class="px-3.5 sm:px-4">
                <div class="flex min-h-[42px] items-center gap-2 rounded-xl border border-kk-border bg-kk-input px-3 focus-within:border-kk-accent focus-within:ring-1 focus-within:ring-kk-accent">
                    <svg class="h-4 w-4 shrink-0 text-kk-text-muted" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd" />
                    </svg>
                    <input
                        x-ref="groupSearchInput"
                        type="text"
                        inputmode="search"
                        role="searchbox"
                        wire:model.live.debounce.250ms="search"
                        @input="query = $event.target.value"
                        aria-label="{{ __('kaskelas.home.search_aria') }}"
                        placeholder="{{ __('kaskelas.home.search_placeholder') }}"
                        class="w-full min-w-0 border-0 bg-transparent py-2 text-sm text-kk-text placeholder:text-kk-text-muted focus:outline-none focus:ring-0"
                    >
                    <button
                        type="button"
                        x-show="query.length > 0"
                        x-cloak
                        @click="clearSearch()"
                        aria-label="{{ __('kaskelas.home.clear_search') }}"
                        class="kk-interactive flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-kk-text-secondary hover:bg-kk-elevated hover:text-kk-text cursor-pointer"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Primary Group Actions --}}
            <div class="grid grid-cols-2 gap-3 px-3.5 sm:px-4">
                <x-ui.button variant="primary" :full-width="true" @click="closeSearch()" wire:click="openCreateSheet">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z" />
                    </svg>
                    <span>{{ __('kaskelas.actions.create_group') }}</span>
                </x-ui.button>

                <x-ui.button variant="secondary" :full-width="true" @click="closeSearch()" wire:click="openJoinSheet">
                    <svg class="h-4 w-4 shrink-0 text-kk-accent" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M10 9a3 3 0 100-6 3 3 0 000 6zM6 8a2 2 0 11-4 0 2 2 0 014 0zM1.49 15.326a.78.78 0 01-.358-.442 3 3 0 014.308-3.516 6.484 6.484 0 00-1.905 3.959c-.023.222-.014.442.025.654a.97.97 0 01-2.07-.655zM16.44 15.98a4.97 4.97 0 002.07-.654.78.78 0 00.357-.442 3 3 0 00-4.308-3.517 6.484 6.484 0 011.907 3.96 2.32 2.32 0 01-.026.654zM18 8a2 2 0 11-4 0 2 2 0 014 0zM5.304 16.19a.844.844 0 01-.277-.71 5 5 0 019.947 0 .843.843 0 01-.277.71A6.975 6.975 0 0110 18a6.974 6.974 0 01-4.696-1.81z" />
                    </svg>
                    <span>{{ __('kaskelas.actions.join_group') }}</span>
                </x-ui.button>
            </div>

            {{-- Section Heading --}}
            <div class="flex items-end justify-between px-4 pt-1">
                <div>
                    <h2 class="font-display text-base font-bold tracking-tight text-kk-text">
                        {{ __('kaskelas.home.groups_heading') }}
                    </h2>
                    <p class="mt-0.5 text-xs text-kk-text-secondary">
                        {{ __('kaskelas.home.groups_subheading') }}
                    </p>
                </div>
                <span class="rounded-full bg-kk-accent-soft px-2.5 py-1 text-[11px] font-semibold text-kk-accent kk-tabular">
                    {{ __('kaskelas.home.list_heading', ['count' => $groups->count()]) }}
                </span>
            </div>

            {{-- Group List --}}
            @if ($groups->isEmpty())
                <div class="px-3.5 sm:px-4">
                    @if ($hasAnyGroup && $search !== '')
                        <x-ui.empty-state
                            title="{{ __('kaskelas.home.no_search_title') }}"
                            description="{{ __('kaskelas.home.no_search_results') }}"
                        />
                    @else
                        <x-ui.empty-state
                            title="{{ __('kaskelas.home.no_groups_title') }}"
                            description="{{ __('kaskelas.home.no_groups_desc') }}"
                        />
                    @endif
                </div>
            @else
                <div
                    class="grid grid-cols-1 gap-3 px-3.5 sm:px-4 md:grid-cols-2"
                    role="list"
                    aria-label="{{ __('kaskelas.home.list_heading', ['count' => $groups->count()]) }}"
                >
                    @foreach ($groups as $item)
                        <x-ui.group-card
                            :href="route('groups.chat', ['group' => $item['id']])"
                            wire:key="group-item-{{ $item['id'] }}"
                            @click="closeSearch()"
                            role="listitem"
                            :name="$item['name']"
                            :description="$item['description']"
                            :avatar-src="$item['avatar_url']"
                        />
                    @endforeach
                </div>
            @endif
        </main>
    </x-app-shell>

    {{-- Create Group Centered Modal --}}
    @if ($showCreateSheet)
        <div
            class="fixed inset-0 z-[90] flex items-center justify-center p-3 sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-label="{{ __('kaskelas.home.create_title') }}"
            x-data
            @keydown.escape.window="$wire.set('showCreateSheet', false)"
        >
            <div
                wire:click="$set('showCreateSheet', false)"
                class="kk-modal-backdrop fixed inset-0"
                style="background-color: var(--kk-backdrop);"
            ></div>

            <form
                wire:submit="createGroup"
                class="kk-modal-panel relative z-10 flex max-h-[82dvh] w-full max-w-[350px] sm:max-w-[390px] flex-col overflow-hidden rounded-2xl border border-kk-border bg-kk-card text-kk-text kk-elevated-shadow"
            >
                <div class="flex items-start justify-between gap-2.5 border-b border-kk-border px-4 py-3">
                    <div>
                        <h2 class="text-sm font-bold text-kk-text">{{ __('kaskelas.home.create_title') }}</h2>
                        <p class="text-xs text-kk-text-secondary">{{ __('kaskelas.home.create_subtitle') }}</p>
                    </div>
                    <button
                        type="button"
                        wire:click="$set('showCreateSheet', false)"
                        class="kk-interactive flex h-8 w-8 items-center justify-center rounded-xl text-kk-text-secondary hover:bg-kk-elevated hover:text-kk-text cursor-pointer"
                        aria-label="{{ __('kaskelas.actions.close') }}"
                    >
                        <svg class="h-4.5 w-4.5" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                        </svg>
                    </button>
                </div>

                <div class="kk-scroll-thin flex-1 space-y-3.5 overflow-y-auto px-4 py-3.5">
                    <x-ui.input
                        :label="__('kaskelas.home.group_name')"
                        name="newGroupName"
                        wire:model="newGroupName"
                        placeholder=""
                        :error="$errors->first('newGroupName')"
                        :required="true"
                    />

                    <div class="space-y-1.5">
                        <label for="new-group-desc" class="block text-xs font-semibold text-kk-text-secondary">
                            {{ __('kaskelas.home.group_desc') }}
                        </label>
                        <textarea
                            id="new-group-desc"
                            rows="2"
                            wire:model="newGroupDescription"
                            placeholder=""
                            class="w-full rounded-xl border border-kk-border bg-kk-input px-3 py-2 text-sm text-kk-text placeholder:text-kk-text-muted focus:border-kk-accent focus:outline-none focus:ring-2 focus:ring-kk-accent/25"
                        ></textarea>
                    </div>

                </div>

                <div class="grid grid-cols-2 gap-2 border-t border-kk-border bg-kk-bg-secondary/70 px-4 py-3">
                    <x-ui.button variant="secondary" wire:click="$set('showCreateSheet', false)">
                        {{ __('kaskelas.actions.cancel') }}
                    </x-ui.button>
                    <x-ui.button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="createGroup">
                        <span wire:loading.remove wire:target="createGroup">{{ __('kaskelas.actions.create_group') }}</span>
                        <span wire:loading wire:target="createGroup">{{ __('kaskelas.home.creating') }}</span>
                    </x-ui.button>
                </div>
            </form>
        </div>
    @endif

    {{-- Join Group Centered Modal --}}
    @if ($showJoinSheet)
        <div
            class="fixed inset-0 z-[90] flex items-center justify-center p-3 sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-label="{{ __('kaskelas.home.join_title') }}"
            x-data
            @keydown.escape.window="$wire.set('showJoinSheet', false)"
        >
            <div
                wire:click="$set('showJoinSheet', false)"
                class="kk-modal-backdrop fixed inset-0"
                style="background-color: var(--kk-backdrop);"
            ></div>

            <div class="kk-modal-panel relative z-10 flex max-h-[82dvh] w-full max-w-[350px] sm:max-w-[390px] flex-col overflow-hidden rounded-2xl border border-kk-border bg-kk-card text-kk-text kk-elevated-shadow">
                <div class="flex items-start justify-between gap-2.5 border-b border-kk-border px-4 py-3">
                    <div>
                        <h2 class="text-sm font-bold text-kk-text">{{ __('kaskelas.home.join_title') }}</h2>
                        <p class="text-xs text-kk-text-secondary">{{ __('kaskelas.home.join_subtitle') }}</p>
                    </div>
                    <button
                        type="button"
                        wire:click="$set('showJoinSheet', false)"
                        class="kk-interactive flex h-8 w-8 items-center justify-center rounded-xl text-kk-text-secondary hover:bg-kk-elevated hover:text-kk-text cursor-pointer"
                        aria-label="{{ __('kaskelas.actions.close') }}"
                    >
                        <svg class="h-4.5 w-4.5" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                        </svg>
                    </button>
                </div>

                <div class="kk-scroll-thin flex-1 space-y-3.5 overflow-y-auto px-4 py-3.5">
                    <form wire:submit="joinGroup" class="space-y-3">
                        <div class="min-w-0 flex-1">
                            <x-ui.input
                                :label="__('kaskelas.home.invite_label')"
                                name="inviteInput"
                                wire:model="inviteInput"
                                placeholder=""
                                :required="true"
                            />
                        </div>
                        <x-ui.button type="submit" variant="primary" :full-width="true" wire:loading.attr="disabled" wire:target="joinGroup">
                            <span wire:loading.remove wire:target="joinGroup">{{ __('kaskelas.home.confirm_join') }}</span>
                            <span wire:loading wire:target="joinGroup">{{ __('kaskelas.home.joining') }}</span>
                        </x-ui.button>
                    </form>

                    @if ($joinError)
                        <x-ui.alert variant="error">
                            {{ $joinError }}
                        </x-ui.alert>
                    @endif

                </div>

                <div class="border-t border-kk-border bg-kk-bg-secondary/70 px-4 py-3">
                    <x-ui.button variant="secondary" :full-width="true" wire:click="$set('showJoinSheet', false)">
                        {{ __('kaskelas.actions.cancel') }}
                    </x-ui.button>
                </div>
            </div>
        </div>
    @endif
</div>
