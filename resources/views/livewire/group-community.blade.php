<div class="min-h-dvh pb-16">
    <x-group-workspace-header
        :group="$group"
        active-tab="community"
        :member-count="$memberCount"
    />

    <main class="kk-page-transition mx-auto w-full max-w-lg lg:max-w-4xl space-y-5 px-4 py-4">
        <section aria-labelledby="community-page-title" class="flex items-center gap-3 rounded-2xl border border-kk-accent/20 bg-kk-accent-soft/30 p-4 shadow-xs">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-kk-accent/20 bg-kk-card text-kk-accent">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M16 20v-1.5a4.5 4.5 0 0 0-4.5-4.5h-3A4.5 4.5 0 0 0 4 18.5V20" />
                    <circle cx="10" cy="7" r="4" />
                    <path d="M16 4.5a4 4 0 0 1 0 7.5m4 8v-1.5a4.5 4.5 0 0 0-3.5-4.38" />
                </svg>
            </div>
            <div class="min-w-0">
                <h2 id="community-page-title" class="font-display text-xl font-bold leading-tight text-kk-text sm:text-2xl">{{ __('kaskelas.community.title') }}</h2>
                <p class="mt-1 text-xs leading-relaxed text-kk-text-secondary">{{ __('kaskelas.community.subtitle') }}</p>
            </div>
        </section>

        {{-- Create Suggestion Card (Stitch saran_voting) --}}
        <section aria-label="{{ __('kaskelas.community.create_suggestion') }}" class="rounded-2xl border border-kk-border/70 bg-kk-card p-4 shadow-xs space-y-3">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-kk-text">{{ __('kaskelas.community.create_suggestion') }}</h2>
                    <p class="text-xs text-kk-text-secondary">{{ __('kaskelas.community.create_suggestion_sub') }}</p>
                </div>
                <x-ui.badge variant="accent" size="xs">{{ __('kaskelas.community.aspiration_badge') }}</x-ui.badge>
            </div>

            <form wire:submit="submitSuggestion" class="space-y-3">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <x-ui.input
                        :label="__('kaskelas.community.suggestion_title')"
                        name="suggestionTitle"
                        wire:model="suggestionTitle"
                        :placeholder="__('kaskelas.community.suggestion_title_ph')"
                        :error="$errors->first('suggestionTitle')"
                        :required="true"
                    />
                    <x-ui.input
                        :label="__('kaskelas.community.estimated_cost')"
                        name="suggestionEstimate"
                        wire:model="suggestionEstimate"
                        inputmode="numeric"
                        prefix="Rp"
                        :placeholder="__('kaskelas.community.estimated_cost_ph')"
                        :error="$errors->first('suggestionEstimate')"
                    />
                </div>

                <div class="space-y-1">
                    <label for="suggestion-desc" class="block text-xs font-semibold text-kk-text-secondary">
                        {{ __('kaskelas.community.reason_label') }} <span class="text-kk-expense">*</span>
                    </label>
                    <textarea
                        id="suggestion-desc"
                        rows="2"
                        wire:model="suggestionDescription"
                        placeholder="{{ __('kaskelas.community.reason_ph') }}"
                        class="w-full rounded-xl border border-kk-border bg-kk-input px-3 py-2 text-sm text-kk-text placeholder:text-kk-text-muted focus:border-kk-accent focus:outline-none focus:ring-1 focus:ring-kk-accent"
                    ></textarea>
                    @if ($errors->has('suggestionDescription'))
                        <p class="text-xs font-medium text-kk-expense">{{ $errors->first('suggestionDescription') }}</p>
                    @endif
                </div>

                {{-- Named vs Anonymous Toggle --}}
                <div class="space-y-1.5">
                    <span class="block text-xs font-semibold text-kk-text-secondary">{{ __('kaskelas.community.author_identity') }}</span>
                    <div class="grid grid-cols-2 gap-1 rounded-xl border border-kk-border bg-kk-input p-1" role="group" aria-label="{{ __('kaskelas.community.author_identity') }}">
                        <button
                            type="button"
                            wire:click="setAnonymous(false)"
                            class="kk-interactive flex min-h-[38px] items-center justify-center gap-1.5 rounded-lg px-2 text-xs font-semibold cursor-pointer {{ ! $isAnonymous ? 'bg-kk-accent text-kk-accent-contrast shadow-xs' : 'text-kk-text-secondary hover:text-kk-text' }}"
                        >
                            <span>{{ __('kaskelas.community.show_name') }}</span>
                        </button>
                        <button
                            type="button"
                            wire:click="setAnonymous(true)"
                            class="kk-interactive flex min-h-[38px] items-center justify-center gap-1.5 rounded-lg px-2 text-xs font-semibold cursor-pointer {{ $isAnonymous ? 'bg-kk-accent text-kk-accent-contrast shadow-xs' : 'text-kk-text-secondary hover:text-kk-text' }}"
                        >
                            <span>{{ __('kaskelas.community.send_anon') }}</span>
                        </button>
                    </div>
                </div>

                <x-ui.button type="submit" variant="primary" :full-width="true">{{ __('kaskelas.community.submit_suggestion') }}</x-ui.button>
            </form>
        </section>

        {{-- Voting Section --}}
        <section aria-label="{{ __('kaskelas.community.voting_heading', ['count' => $polls->count()]) }}" class="space-y-3">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-sm font-semibold text-kk-text">{{ __('kaskelas.community.voting_heading', ['count' => $polls->count()]) }}</h2>
                @if ($isAdmin)
                    <x-ui.button size="sm" variant="secondary" wire:click="openPollModal">
                        {{ __('kaskelas.community.create_poll') }}
                    </x-ui.button>
                @endif
            </div>

            @if ($polls->isEmpty())
                <x-ui.empty-state
                    title="{{ __('kaskelas.community.no_polls_title') }}"
                    description="{{ $isAdmin ? __('kaskelas.community.no_polls_admin') : __('kaskelas.community.no_polls_member') }}"
                />
            @else
                <div class="space-y-3">
                    @foreach ($polls as $poll)
                        @php
                            $totalVotes = (int) $poll->votes_count;
                            $myVoteOptionId = $userVotesByPoll[$poll->id] ?? null;
                            $isOpen = $poll->isOpen();
                        @endphp
                        <article wire:key="poll-card-{{ $poll->id }}" class="rounded-2xl border border-kk-border/70 bg-kk-card p-4 shadow-xs space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0 space-y-1">
                                    <x-ui.badge :variant="$isOpen ? 'accent' : 'neutral'" size="xs">
                                        {{ $isOpen ? __('kaskelas.community.poll_active') : __('kaskelas.community.poll_closed') }}
                                    </x-ui.badge>
                                    <h3 class="font-display text-lg font-bold text-kk-text">{{ $poll->title }}</h3>
                                </div>
                                @if ($isAdmin && $isOpen)
                                    <button type="button" wire:click="closePoll({{ $poll->id }})" class="shrink-0 text-xs font-semibold text-kk-expense hover:underline cursor-pointer">
                                        {{ __('kaskelas.community.close_poll') }}
                                    </button>
                                @endif
                            </div>

                            @if ($poll->description)
                                <p class="text-sm text-kk-text-secondary">{{ $poll->description }}</p>
                            @endif

                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-kk-border/50 bg-kk-bg-secondary px-3 py-2 text-xs">
                                <span class="text-kk-text-secondary">{{ __('kaskelas.community.deadline', ['date' => $poll->closes_at?->translatedFormat('d M Y, H.i')]) }}</span>
                                <span class="font-semibold text-kk-accent kk-tabular">{{ __('kaskelas.community.votes_count', ['count' => $totalVotes]) }}</span>
                            </div>

                            <div class="space-y-2" role="radiogroup" aria-label="{{ $poll->title }}">
                                @foreach ($poll->options as $opt)
                                    @php
                                        $optVotes = (int) $opt->votes_count;
                                        $pct = $totalVotes > 0 ? (int) round(($optVotes / $totalVotes) * 100) : 0;
                                        $isChosen = (int) $myVoteOptionId === (int) $opt->id;
                                    @endphp
                                    <button
                                        type="button"
                                        wire:key="poll-opt-{{ $opt->id }}"
                                        wire:click="castVote({{ $poll->id }}, {{ $opt->id }})"
                                        @disabled(! $isOpen)
                                        class="kk-interactive w-full rounded-xl border p-3 text-left cursor-pointer disabled:cursor-default {{ $isChosen ? 'border-kk-accent bg-kk-accent-soft/50' : 'border-kk-border bg-kk-bg-secondary/60 hover:bg-kk-bg-secondary' }}"
                                    >
                                        <div class="flex items-center justify-between gap-2 text-xs font-semibold">
                                            <span class="text-kk-text">{{ $opt->label }}</span>
                                            <span class="kk-tabular {{ $isChosen ? 'text-kk-accent' : 'text-kk-text-secondary' }}">{{ $pct }}%</span>
                                        </div>
                                        <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-kk-input">
                                            <div class="h-full rounded-full transition-all {{ $isChosen ? 'bg-kk-accent' : 'bg-kk-info' }}" style="width: {{ max($pct, $optVotes > 0 ? 4 : 0) }}%"></div>
                                        </div>
                                        <p class="mt-1 text-[11px] text-kk-text-secondary kk-tabular">
                                            {{ __('kaskelas.community.votes_label', ['count' => $optVotes]) }} @if ($isChosen) · <strong class="text-kk-accent">{{ __('kaskelas.community.your_choice') }}</strong> @endif
                                        </p>
                                    </button>
                                @endforeach
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Student Suggestions List --}}
        <section aria-label="{{ __('kaskelas.community.suggestions_heading', ['count' => $suggestions->count()]) }}" class="space-y-3">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-sm font-semibold text-kk-text">{{ __('kaskelas.community.suggestions_heading', ['count' => $suggestions->count()]) }}</h2>
                <span class="text-[11px] text-kk-text-secondary">{{ __('kaskelas.community.inclusive_note') }}</span>
            </div>

            @if ($suggestions->isEmpty())
                <x-ui.empty-state
                    title="{{ __('kaskelas.community.no_suggestions_title') }}"
                    description="{{ __('kaskelas.community.no_suggestions_desc') }}"
                />
            @else
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-3">
                    @foreach ($suggestions as $s)
                        @php
                            $authorDisplay = $s->is_anonymous ? __('kaskelas.community.anon_author') : ($s->author?->name ?? __('kaskelas.roles.member'));
                            $hasSupported = in_array($s->id, $userSupportedIds, true);
                            $statusMap = [
                                'pending' => [__('kaskelas.community.status_pending'), 'neutral'],
                                'reviewing' => [__('kaskelas.community.status_reviewing'), 'neutral'],
                                'in_voting' => [__('kaskelas.community.status_in_voting'), 'accent'],
                                'approved' => [__('kaskelas.community.status_approved'), 'income'],
                                'rejected' => [__('kaskelas.community.status_rejected'), 'expense'],
                            ];
                            [$statusLabel, $statusVariant] = $statusMap[$s->status] ?? [__('kaskelas.community.status_reviewing'), 'neutral'];
                        @endphp
                        <article wire:key="suggestion-{{ $s->id }}" class="relative flex flex-col justify-between gap-3 rounded-2xl border border-kk-border/70 bg-kk-card p-4 shadow-xs">
                            <div class="space-y-2.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        @if ($s->is_anonymous)
                                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-kk-input text-kk-text-secondary" aria-hidden="true">
                                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                                    <path fill-rule="evenodd" d="M3.28 2.22a.75.75 0 00-1.06 1.06l14.5 14.5a.75.75 0 101.06-1.06l-1.745-1.745a10.029 10.029 0 003.3-4.38 1.651 1.651 0 000-1.185A10.004 10.004 0 009.999 3a9.956 9.956 0 00-4.744 1.194L3.28 2.22z" clip-rule="evenodd" />
                                                </svg>
                                            </div>
                                        @else
                                            <x-ui.avatar :name="$authorDisplay" size="sm" />
                                        @endif

                                        <div class="min-w-0">
                                            <button type="button" wire:click="openSuggestionDetail({{ $s->id }})" class="text-left font-bold text-sm text-kk-text hover:text-kk-accent truncate block max-w-full cursor-pointer">
                                                {{ $s->title }}
                                            </button>
                                            <p class="truncate text-[11px] text-kk-text-secondary">
                                                {{ $authorDisplay }} · {{ $s->created_at?->format('d M Y') }}
                                                @if ($s->estimated_amount_idr)
                                                    · Est. {{ \App\Services\FinanceLedgerService::formatIdr($s->estimated_amount_idr) }}
                                                @endif
                                            </p>
                                        </div>
                                    </div>

                                    <div class="flex shrink-0 items-center gap-1">
                                        <x-ui.badge :variant="$statusVariant" size="xs">{{ $statusLabel }}</x-ui.badge>
                                        @if ($isAdmin || (int) $s->user_id === (int) auth()->id())
                                            <div x-data @click.outside="$wire.closeSuggestionMenu()">
                                                <button type="button" wire:click="toggleSuggestionMenu({{ $s->id }})" aria-label="Menu aksi usulan" aria-expanded="{{ $openSuggestionMenuId === $s->id ? 'true' : 'false' }}" class="kk-interactive flex h-9 w-9 items-center justify-center rounded-full text-kk-text-secondary hover:bg-kk-input hover:text-kk-text">
                                                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 3a1.5 1.5 0 110 3 1.5 1.5 0 010-3zM10 8.5a1.5 1.5 0 110 3 1.5 1.5 0 010-3zM10 14a1.5 1.5 0 110 3 1.5 1.5 0 010-3z" /></svg>
                                                </button>
                                                @if ($openSuggestionMenuId === $s->id)
                                                    <div x-transition class="absolute right-4 top-14 z-40 w-44 rounded-xl border border-kk-border bg-kk-card p-1.5 text-xs text-kk-text shadow-lg">
                                                        @if ((int) $s->user_id === (int) auth()->id())
                                                            <button type="button" wire:click="startEditSuggestion({{ $s->id }})" class="block w-full rounded-lg px-3 py-2 text-left hover:bg-kk-bg-secondary">Edit usulan</button>
                                                            <button type="button" wire:click="requestDeleteSuggestion({{ $s->id }})" class="block w-full rounded-lg px-3 py-2 text-left text-kk-expense hover:bg-kk-bg-secondary">Hapus usulan</button>
                                                        @elseif ($isAdmin)
                                                            <button type="button" wire:click="requestDeleteSuggestion({{ $s->id }})" class="block w-full rounded-lg px-3 py-2 text-left text-kk-expense hover:bg-kk-bg-secondary">Hapus usulan</button>
                                                        @endif
                                                    </div>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <p class="text-xs leading-relaxed text-kk-text">{{ $s->description }}</p>

                                @if ($s->admin_response)
                                    <div class="rounded-xl border border-kk-border/60 bg-kk-bg-secondary p-2.5 space-y-0.5 text-xs">
                                        <p class="font-semibold text-kk-accent">{{ __('kaskelas.community.admin_response_by', ['name' => $s->responder?->name ?? __('kaskelas.roles.admin')]) }}</p>
                                        <p class="text-kk-text-secondary">{{ $s->admin_response }}</p>
                                    </div>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-kk-border/40 pt-2.5">
                                <div class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        wire:click="toggleSupport({{ $s->id }})"
                                        class="kk-interactive inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold cursor-pointer {{ $hasSupported ? 'border-kk-accent bg-kk-accent-soft text-kk-accent' : 'border-kk-border bg-kk-bg-secondary text-kk-text-secondary hover:text-kk-text' }}"
                                    >
                                        <span>👍</span>
                                        <span class="kk-tabular">{{ __('kaskelas.community.support_btn', ['count' => $s->supports_count]) }}</span>
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="openSuggestionDetail({{ $s->id }})"
                                        class="text-xs font-semibold text-kk-text-secondary hover:text-kk-text cursor-pointer"
                                    >
                                        {{ __('kaskelas.actions.detail') }}
                                    </button>
                                </div>

                                @if ($isAdmin)
                                    <div class="flex items-center gap-2">
                                        <button type="button" wire:click="openRespondModal({{ $s->id }})" class="text-xs font-semibold text-kk-accent hover:underline cursor-pointer">
                                            {{ __('kaskelas.community.respond') }}
                                        </button>
                                        <button type="button" wire:click="openPollModal({{ $s->id }})" class="text-xs font-semibold text-kk-info hover:underline cursor-pointer">
                                            {{ __('kaskelas.community.make_poll') }}
                                        </button>
                                    </div>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </main>

    {{-- Admin Centered Modal: Create Voting Session --}}
    @if ($isAdmin && $showPollModal)
        <div
            class="fixed inset-0 z-[90] flex items-center justify-center p-3 sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-label="{{ __('kaskelas.community.open_poll_title') }}"
            x-data
            @keydown.escape.window="$wire.set('showPollModal', false)"
        >
            <div wire:click="$set('showPollModal', false)" class="kk-modal-backdrop fixed inset-0" style="background-color: var(--kk-backdrop);"></div>

            <form wire:submit="createPoll" class="kk-modal-panel relative z-10 flex max-h-[82dvh] w-full max-w-[350px] sm:max-w-[390px] flex-col overflow-hidden rounded-2xl border border-kk-border bg-kk-card text-kk-text kk-elevated-shadow">
                <div class="flex items-center justify-between border-b border-kk-border px-4 py-3">
                    <h2 class="text-sm font-bold text-kk-text">{{ __('kaskelas.community.open_poll_title') }}</h2>
                    <button type="button" wire:click="$set('showPollModal', false)" class="kk-interactive flex h-8 w-8 items-center justify-center rounded-xl text-kk-text-secondary hover:bg-kk-elevated cursor-pointer" aria-label="{{ __('kaskelas.actions.close') }}">✕</button>
                </div>

                <div class="kk-scroll-thin flex-1 space-y-3.5 overflow-y-auto px-4 py-3.5">
                    <x-ui.input :label="__('kaskelas.community.poll_title')" name="pollTitle" wire:model="pollTitle" :placeholder="__('kaskelas.community.poll_title_ph')" :error="$errors->first('pollTitle')" :required="true" />

                    <x-ui.input :label="__('kaskelas.community.poll_desc')" name="pollDescription" wire:model="pollDescription" :placeholder="__('kaskelas.community.poll_desc_ph')" />

                    <x-ui.input :label="__('kaskelas.community.poll_closes_at')" name="pollClosesAt" type="datetime-local" wire:model="pollClosesAt" :error="$errors->first('pollClosesAt')" :required="true" />

                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-kk-text-secondary">{{ __('kaskelas.community.poll_options') }}</span>
                            @if (count($pollOptions) < 5)
                                <button type="button" wire:click="addPollOption" class="text-xs font-semibold text-kk-accent hover:underline cursor-pointer">{{ __('kaskelas.community.add_option') }}</button>
                            @endif
                        </div>

                        @foreach ($pollOptions as $idx => $optVal)
                            <input
                                type="text"
                                wire:model="pollOptions.{{ $idx }}"
                                placeholder="{{ __('kaskelas.community.option_ph', ['num' => $idx + 1]) }}"
                                class="min-h-[40px] w-full rounded-xl border border-kk-border bg-kk-input px-3 py-2 text-sm text-kk-text placeholder:text-kk-text-muted focus:border-kk-accent focus:outline-none"
                            >
                        @endforeach

                        @if ($errors->has('pollOptions'))
                            <p class="text-xs font-medium text-kk-expense">{{ $errors->first('pollOptions') }}</p>
                        @endif
                    </div>

                    <label class="flex items-center justify-between gap-3 rounded-xl border border-kk-border bg-kk-bg-secondary p-3 cursor-pointer">
                        <span class="text-xs font-medium text-kk-text">{{ __('kaskelas.community.allow_change') }}</span>
                        <input type="checkbox" wire:model="pollAllowChange" class="h-4.5 w-4.5 rounded border-kk-border bg-kk-input text-kk-accent">
                    </label>
                </div>

                <div class="grid grid-cols-2 gap-2 border-t border-kk-border bg-kk-bg-secondary/70 px-4 py-3">
                    <x-ui.button variant="secondary" wire:click="$set('showPollModal', false)">{{ __('kaskelas.actions.cancel') }}</x-ui.button>
                    <x-ui.button type="submit" variant="primary">{{ __('kaskelas.community.start_poll') }}</x-ui.button>
                </div>
            </form>
        </div>
    @endif

    {{-- Admin Centered Modal: Respond to Suggestion --}}
    @if ($isAdmin && $respondingSuggestionId)
        <div
            class="fixed inset-0 z-[90] flex items-center justify-center p-3 sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-label="{{ __('kaskelas.community.respond_title') }}"
            x-data
            @keydown.escape.window="$wire.set('respondingSuggestionId', null)"
        >
            <div wire:click="$set('respondingSuggestionId', null)" class="kk-modal-backdrop fixed inset-0" style="background-color: var(--kk-backdrop);"></div>

            <form wire:submit="saveSuggestionResponse" class="kk-modal-panel relative z-10 flex max-h-[82dvh] w-full max-w-[350px] sm:max-w-[390px] flex-col overflow-hidden rounded-2xl border border-kk-border bg-kk-card text-kk-text kk-elevated-shadow">
                <div class="flex items-center justify-between border-b border-kk-border px-4 py-3">
                    <h2 class="text-sm font-bold text-kk-text">{{ __('kaskelas.community.respond_title') }}</h2>
                    <button type="button" wire:click="$set('respondingSuggestionId', null)" class="kk-interactive flex h-8 w-8 items-center justify-center rounded-xl text-kk-text-secondary hover:bg-kk-elevated cursor-pointer" aria-label="{{ __('kaskelas.actions.close') }}">✕</button>
                </div>

                <div class="space-y-3.5 px-4 py-3.5">
                    <x-ui.select
                        :label="__('kaskelas.community.suggestion_status')"
                        name="responseStatus"
                        wire:model="responseStatus"
                        :options="[
                            'reviewing' => __('kaskelas.community.status_reviewing'),
                            'in_voting' => __('kaskelas.community.status_in_voting'),
                            'approved' => __('kaskelas.community.status_approved'),
                            'rejected' => __('kaskelas.community.status_rejected'),
                        ]"
                    />

                    <div class="space-y-1">
                        <label class="block text-xs font-semibold text-kk-text-secondary">{{ __('kaskelas.community.official_response') }}</label>
                        <textarea rows="3" wire:model="responseText" placeholder="{{ __('kaskelas.community.official_response_ph') }}" class="w-full rounded-xl border border-kk-border bg-kk-input px-3 py-2 text-sm text-kk-text focus:border-kk-accent focus:outline-none"></textarea>
                        @if ($errors->has('responseText'))
                            <p class="text-xs font-medium text-kk-expense">{{ $errors->first('responseText') }}</p>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2 border-t border-kk-border bg-kk-bg-secondary/70 px-4 py-3">
                    <x-ui.button variant="secondary" wire:click="$set('respondingSuggestionId', null)">{{ __('kaskelas.actions.cancel') }}</x-ui.button>
                    <x-ui.button type="submit" variant="primary">{{ __('kaskelas.community.save_response') }}</x-ui.button>
                </div>
            </form>
        </div>
    @endif

    {{-- Centered Suggestion Detail Modal --}}
    @if ($detailSuggestion)
        @php
            $detailAuthor = $detailSuggestion->is_anonymous ? __('kaskelas.community.anon_author') : ($detailSuggestion->author?->name ?? __('kaskelas.roles.member'));
            $linkedPoll = $detailSuggestion->polls->first();
        @endphp
        <div
            class="fixed inset-0 z-[90] flex items-center justify-center p-3 sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-label="{{ $detailSuggestion->title }}"
            x-data
            @keydown.escape.window="$wire.closeSuggestionDetail()"
        >
            <div wire:click="closeSuggestionDetail" class="kk-modal-backdrop fixed inset-0" style="background-color: var(--kk-backdrop);"></div>

            <div class="kk-modal-panel relative z-10 flex max-h-[82dvh] w-full max-w-[350px] sm:max-w-[390px] flex-col overflow-hidden rounded-2xl border border-kk-border bg-kk-card text-kk-text kk-elevated-shadow">
                <div class="flex items-start justify-between gap-2.5 border-b border-kk-border px-4 py-3">
                    <div class="min-w-0">
                        <h2 class="truncate text-sm font-bold text-kk-text">{{ $detailSuggestion->title }}</h2>
                        <p class="text-xs text-kk-text-secondary">
                            {{ __('kaskelas.community.detail_author', ['name' => $detailAuthor, 'date' => $detailSuggestion->created_at?->translatedFormat('d M Y, H.i')]) }}
                        </p>
                    </div>
                    <button type="button" wire:click="closeSuggestionDetail" class="kk-interactive flex h-8 w-8 items-center justify-center rounded-xl text-kk-text-secondary hover:bg-kk-elevated cursor-pointer" aria-label="{{ __('kaskelas.actions.close') }}">✕</button>
                </div>

                <div class="kk-scroll-thin flex-1 space-y-3 overflow-y-auto px-4 py-3.5 text-xs">
                    @if ($detailSuggestion->estimated_amount_idr)
                        <div class="rounded-xl border border-kk-border bg-kk-bg-secondary p-3 flex items-center justify-between">
                            <span class="text-kk-text-secondary">{{ __('kaskelas.community.est_label') }}</span>
                            <span class="font-display text-sm font-bold text-kk-accent kk-tabular">{{ \App\Services\FinanceLedgerService::formatIdr($detailSuggestion->estimated_amount_idr) }}</span>
                        </div>
                    @endif

                    <div class="space-y-1">
                        <p class="font-semibold text-kk-text-secondary">{{ __('kaskelas.community.reason_label') }}</p>
                        <p class="text-sm leading-relaxed text-kk-text">{{ $detailSuggestion->description }}</p>
                    </div>

                    <div class="flex items-center justify-between rounded-xl border border-kk-border/60 bg-kk-bg-secondary/60 px-3 py-2">
                        <span class="text-kk-text-secondary">{{ __('kaskelas.community.supports_label') }}</span>
                        <span class="font-bold text-kk-accent kk-tabular">{{ __('kaskelas.community.supports_value', ['count' => $detailSuggestion->supports_count]) }}</span>
                    </div>

                    @if ($detailSuggestion->admin_response)
                        <div class="rounded-xl border border-kk-border bg-kk-bg-secondary p-3 space-y-1">
                            <p class="font-semibold text-kk-accent">{{ __('kaskelas.community.admin_response_by', ['name' => $detailSuggestion->responder?->name ?? __('kaskelas.roles.admin')]) }}</p>
                            <p class="text-kk-text">{{ $detailSuggestion->admin_response }}</p>
                        </div>
                    @endif

                    @if ($linkedPoll)
                        <div class="rounded-xl border border-kk-accent/40 bg-kk-accent-soft/30 p-3">
                            <p class="font-semibold text-kk-accent">{{ __('kaskelas.community.linked_poll') }}</p>
                            <p class="text-kk-text mt-0.5">{{ $linkedPoll->title }} ({{ $linkedPoll->isOpen() ? __('kaskelas.community.poll_active') : __('kaskelas.community.poll_closed') }})</p>
                        </div>
                    @endif
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-kk-border bg-kk-bg-secondary/70 px-4 py-3">
                    @if ($isAdmin || (int) $detailSuggestion->user_id === (int) auth()->id())
                        <div class="flex flex-wrap items-center gap-3">
                            @if ((int) $detailSuggestion->user_id === (int) auth()->id())
                                <button type="button" wire:click="startEditSuggestion({{ $detailSuggestion->id }})" class="text-xs font-semibold text-kk-accent hover:underline cursor-pointer">Edit usulan</button>
                            @endif
                            <button type="button" wire:click="requestDeleteSuggestion({{ $detailSuggestion->id }})" class="text-xs font-semibold text-kk-expense hover:underline cursor-pointer">
                                {{ __('kaskelas.community.delete_suggestion') }}
                            </button>
                        </div>
                    @else
                        <span></span>
                    @endif

                    <x-ui.button variant="secondary" wire:click="closeSuggestionDetail">{{ __('kaskelas.actions.close') }}</x-ui.button>
                </div>
            </div>
        </div>
    @endif

    @if ($editingSuggestionId)
        <div class="fixed inset-0 z-[95] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="Edit usulan" x-data @keydown.escape.window="$wire.cancelEditSuggestion()">
            <div class="kk-modal-backdrop fixed inset-0" style="background-color: var(--kk-backdrop);" wire:click="cancelEditSuggestion"></div>
            <form wire:submit="saveEditedSuggestion" class="kk-modal-panel relative z-10 w-full max-w-md space-y-3 rounded-2xl border border-kk-border bg-kk-card p-4 shadow-xl">
                <h2 class="text-sm font-bold text-kk-text">Edit usulan</h2>
                <label class="block space-y-1">
                    <span class="text-xs font-semibold text-kk-text-secondary">Judul</span>
                    <input type="text" wire:model="editingSuggestionTitle" maxlength="140" class="w-full rounded-xl border border-kk-border bg-kk-input px-3 py-2 text-sm text-kk-text">
                    @error('editingSuggestionTitle')<span class="text-xs text-kk-expense">{{ $message }}</span>@enderror
                </label>
                <label class="block space-y-1">
                    <span class="text-xs font-semibold text-kk-text-secondary">Estimasi biaya (opsional)</span>
                    <input type="text" inputmode="numeric" wire:model="editingSuggestionEstimate" class="w-full rounded-xl border border-kk-border bg-kk-input px-3 py-2 text-sm text-kk-text">
                    @error('editingSuggestionEstimate')<span class="text-xs text-kk-expense">{{ $message }}</span>@enderror
                </label>
                <label class="block space-y-1">
                    <span class="text-xs font-semibold text-kk-text-secondary">Alasan & keterangan</span>
                    <textarea rows="4" wire:model="editingSuggestionDescription" maxlength="1000" class="w-full rounded-xl border border-kk-border bg-kk-input px-3 py-2 text-sm text-kk-text"></textarea>
                    @error('editingSuggestionDescription')<span class="text-xs text-kk-expense">{{ $message }}</span>@enderror
                </label>
                <div class="grid grid-cols-2 gap-2">
                    <x-ui.button variant="secondary" wire:click="cancelEditSuggestion">Batal</x-ui.button>
                    <x-ui.button type="submit">Simpan</x-ui.button>
                </div>
            </form>
        </div>
    @endif

    @if ($pendingDeleteSuggestion)
        <div class="fixed inset-0 z-[95] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="Konfirmasi hapus usulan" x-data @keydown.escape.window="$wire.cancelDeleteSuggestion()">
            <div class="kk-modal-backdrop fixed inset-0" style="background-color: var(--kk-backdrop);" wire:click="cancelDeleteSuggestion"></div>
            <div class="kk-modal-panel relative z-10 w-full max-w-sm space-y-4 rounded-2xl border border-kk-border bg-kk-card p-4 shadow-xl">
                <div>
                    <h2 class="text-sm font-bold text-kk-text">Hapus usulan?</h2>
                    <p class="mt-1 text-xs text-kk-text-secondary">Usulan “{{ $pendingDeleteSuggestion->title }}” akan dihapus.</p>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <x-ui.button variant="secondary" wire:click="cancelDeleteSuggestion">Batal</x-ui.button>
                    <x-ui.button variant="danger" wire:click="confirmDeleteSuggestion">Hapus usulan</x-ui.button>
                </div>
            </div>
        </div>
    @endif
</div>
