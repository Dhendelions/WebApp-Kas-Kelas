<div class="flex min-h-dvh flex-col bg-kk-bg">
    <x-group-workspace-header
        :group="$group"
        active-tab="chat"
        :member-count="$memberCount"
    />

    {{-- Chat Stream (matches Stitch obrolan_grup) --}}
    <main wire:poll.10s="markMessagesAsRead" class="kk-page-transition mx-auto flex w-full max-w-lg lg:max-w-4xl flex-1 flex-col gap-4 px-4 py-4 pb-32">
        @if ($messages->isEmpty())
            <div class="my-auto py-8">
                <x-ui.empty-state
                    title="{{ __('kaskelas.chat.empty_title') }}"
                    description="{{ __('kaskelas.chat.empty_desc') }}"
                />
            </div>
        @else
            @php
                $lastDateKey = null;
                $unreadDividerShown = false;
                $currentUserId = auth()->id();
            @endphp

            @foreach ($messages as $msg)
                @php
                    $dateKey = $msg->created_at?->format('Y-m-d') ?? '';
                    $dateLabel = $msg->created_at
                        ? ($msg->created_at->isToday() ? __('kaskelas.chat.today') : ($msg->created_at->isYesterday() ? __('kaskelas.chat.yesterday') : $msg->created_at->translatedFormat('d M Y')))
                        : '';
                    $isOutgoing = (int) $msg->user_id === (int) $currentUserId;
                    $senderIsAdmin = ($roleMap[$msg->user_id] ?? 'member') === \App\Models\Group::ROLE_ADMIN;
                    $showUnreadDivider = ! $unreadDividerShown
                        && ! $isOutgoing
                        && $entryLastReadId !== null
                        && $msg->id > $entryLastReadId;
                    if ($showUnreadDivider) {
                        $unreadDividerShown = true;
                    }
                    $isReadByOther = $isOutgoing && $otherReadCursor >= $msg->id;
                @endphp

                @if ($dateKey !== $lastDateKey)
                    @php($lastDateKey = $dateKey)
                    <div class="my-1 flex justify-center">
                        <span class="rounded-full border border-kk-border/60 bg-kk-input px-3 py-1 text-[11px] font-medium text-kk-text-secondary">
                            {{ $dateLabel }}
                        </span>
                    </div>
                @endif

                @if ($showUnreadDivider)
                    <div class="my-1 flex items-center gap-2" role="separator" aria-label="{{ __('kaskelas.chat.unread_divider') }}">
                        <span class="h-px flex-1 bg-kk-accent/35"></span>
                        <span class="text-[11px] font-medium text-kk-accent">
                            {{ __('kaskelas.chat.unread_divider') }}
                        </span>
                        <span class="h-px flex-1 bg-kk-accent/35"></span>
                    </div>
                @endif

                @if ($isOutgoing)
                    <div wire:key="msg-{{ $msg->id }}" class="relative flex max-w-[82%] flex-col items-end self-end min-w-0 sm:max-w-[70%] lg:max-w-[min(70%,34rem)]" x-data="{ messageMenuOpen: false }" @click.outside="messageMenuOpen = false" @keydown.escape.window="messageMenuOpen = false">
                        <div class="relative w-full min-w-0">
                            <div class="w-full min-w-0 rounded-2xl rounded-br-sm border border-kk-accent/25 bg-kk-bubble-out p-2.5 text-[13px] leading-[1.45] text-kk-bubble-out-text shadow-xs flex flex-col gap-1.5">
                            @if ($msg->pinned_at)
                                <span class="inline-flex w-fit items-center gap-1 rounded-full bg-white/15 px-2 py-0.5 text-[10px] font-semibold">
                                    <span aria-hidden="true">📌</span> Disematkan
                                </span>
                            @endif
                            @if ($msg->replyTo)
                                <div class="min-w-0 rounded-lg border-l-2 border-kk-accent bg-black/15 px-2.5 py-1 text-xs">
                                    <p class="font-semibold text-kk-bubble-out-text">{{ $msg->replyTo->sender?->name ?? __('kaskelas.roles.member') }}</p>
                                    <p class="truncate text-kk-bubble-out-muted">{{ $msg->replyTo->previewText() }}</p>
                                </div>
                            @endif

                            @if ($msg->body)
                                <p class="whitespace-pre-wrap break-words">{{ $msg->body }}</p>
                            @endif

                            @foreach ($msg->attachments as $att)
                                <div class="space-y-1.5 pt-0.5">
                                    @if ($att->is_image)
                                        <a href="{{ $att->previewUrl() }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-xl border border-black/15">
                                            <img src="{{ $att->previewUrl() }}" alt="{{ $att->original_name }}" class="max-h-56 w-full object-cover" loading="lazy">
                                        </a>
                                    @endif

                                    <a href="{{ $att->downloadUrl() }}" class="flex items-center gap-2 rounded-xl bg-black/15 px-2.5 py-2 text-xs hover:bg-black/25 transition-colors">
                                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M15.621 4.379a3 3 0 00-4.242 0l-7 7a3 3 0 004.241 4.243h.001l.497-.5a.75.75 0 011.064 1.057l-.498.501-.002.002a4.5 4.5 0 01-6.364-6.364l7-7a4.5 4.5 0 016.368 6.36l-3.455 3.553A2.625 2.625 0 119.52 9.52l3.45-3.451a.75.75 0 111.061 1.06l-3.45 3.451a1.125 1.125 0 001.587 1.595l3.454-3.553a3 3 0 000-4.242z" clip-rule="evenodd" />
                                        </svg>
                                        <span class="min-w-0 flex-1 truncate font-medium">{{ $att->original_name }}</span>
                                        <span class="shrink-0 text-[10px] opacity-80 kk-tabular">{{ $att->humanSize() }}</span>
                                    </a>
                                </div>
                            @endforeach

                            <div class="flex items-center justify-between gap-3 pt-0.5 text-[11px] text-kk-bubble-out-muted">
                                <span class="flex items-center gap-2">
                                    @if ($msg->edited_at)<span class="italic">Diedit</span>@endif
                                </span>
                                <span class="inline-flex items-center gap-1 kk-tabular">
                                    <span>{{ $msg->created_at?->format('H.i') }}</span>
                                    <button type="button" wire:click="openReadInfo({{ $msg->id }})" class="font-semibold hover:text-white" aria-label="Info pesan: siapa yang sudah melihat">
                                        {{ $isReadByOther ? '✓✓' : '✓' }}
                                    </button>
                                </span>
                            </div>
                            </div>
                            <button type="button" @click.stop="messageMenuOpen = !messageMenuOpen" aria-label="Menu aksi pesan" :aria-expanded="messageMenuOpen.toString()" class="kk-interactive before:absolute before:-inset-1.5 before:content-[''] absolute -right-1 -top-2 z-20 flex h-8 w-8 items-center justify-center rounded-full border border-kk-border bg-kk-card text-kk-text-secondary shadow-sm hover:text-kk-text">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 3a1.5 1.5 0 110 3 1.5 1.5 0 010-3zM10 8.5a1.5 1.5 0 110 3 1.5 1.5 0 010-3zM10 14a1.5 1.5 0 110 3 1.5 1.5 0 010-3z" /></svg>
                            </button>
                            <div x-cloak x-show="messageMenuOpen" x-transition class="absolute right-0 top-8 z-40 w-44 max-w-[calc(100vw-1.5rem)] rounded-xl border border-kk-border bg-kk-card p-1.5 text-xs text-kk-text shadow-lg">
                                    <button type="button" @click="messageMenuOpen = false" wire:click="setReplyTo({{ $msg->id }})" class="block w-full rounded-lg px-3 py-2 text-left hover:bg-kk-bg-secondary">{{ __('kaskelas.actions.reply') }}</button>
                                    @if ($msg->body)
                                        <button type="button" @click="messageMenuOpen = false" wire:click="startEditMessage({{ $msg->id }})" class="block w-full rounded-lg px-3 py-2 text-left hover:bg-kk-bg-secondary">Edit pesan</button>
                                    @endif
                                    <button type="button" @click="messageMenuOpen = false" wire:click="requestDeleteMessage({{ $msg->id }})" class="block w-full rounded-lg px-3 py-2 text-left text-kk-expense hover:bg-kk-bg-secondary">Hapus pesan</button>
                                    @if ($isAdmin)
                                        <button type="button" @click="messageMenuOpen = false" wire:click="togglePinMessage({{ $msg->id }})" class="block w-full rounded-lg px-3 py-2 text-left hover:bg-kk-bg-secondary">{{ $msg->pinned_at ? 'Lepas sematan' : 'Sematkan pesan' }}</button>
                                    @endif
                                    <button type="button" @click="messageMenuOpen = false" wire:click="openReadInfo({{ $msg->id }})" class="block w-full rounded-lg px-3 py-2 text-left hover:bg-kk-bg-secondary">Info pesan</button>
                            </div>
                        </div>
                    </div>
                @else
                    <div wire:key="msg-{{ $msg->id }}" class="relative flex max-w-[82%] items-end gap-2 min-w-0 sm:max-w-[70%] lg:max-w-[min(70%,34rem)]" x-data="{ messageMenuOpen: false }" @click.outside="messageMenuOpen = false" @keydown.escape.window="messageMenuOpen = false">
                        <x-ui.avatar :name="$msg->sender?->name ?? __('kaskelas.roles.member')" :src="$msg->sender?->avatarUrl()" size="xs" />

                        <div class="relative min-w-0">
                            <div class="min-w-0 rounded-2xl rounded-bl-sm border border-kk-border/70 bg-kk-card p-2.5 text-[13px] leading-[1.45] text-kk-text shadow-xs flex flex-col gap-1">
                            @if ($msg->pinned_at)
                                <span class="inline-flex w-fit items-center gap-1 rounded-full bg-kk-accent-soft px-2 py-0.5 text-[10px] font-semibold text-kk-accent">
                                    <span aria-hidden="true">📌</span> Disematkan
                                </span>
                            @endif
                            <div class="flex items-center gap-1.5 pr-7">
                                <span class="truncate text-[11px] font-semibold text-kk-accent">
                                    {{ $msg->sender?->name ?? __('kaskelas.roles.member') }}
                                </span>
                                @if ($senderIsAdmin)
                                    <x-ui.badge variant="admin" size="xs">{{ __('kaskelas.roles.admin') }}</x-ui.badge>
                                @endif
                            </div>

                            @if ($msg->replyTo)
                                <div class="min-w-0 rounded-lg border-l-2 border-kk-accent bg-kk-input px-2.5 py-1 text-xs">
                                    <p class="font-semibold text-kk-accent">{{ $msg->replyTo->sender?->name ?? __('kaskelas.roles.member') }}</p>
                                    <p class="truncate text-kk-text-secondary">{{ $msg->replyTo->previewText() }}</p>
                                </div>
                            @endif

                            @if ($msg->body)
                                <p class="whitespace-pre-wrap break-words">{{ $msg->body }}</p>
                            @endif

                            @foreach ($msg->attachments as $att)
                                <div class="space-y-1.5 pt-0.5">
                                    @if ($att->is_image)
                                        <a href="{{ $att->previewUrl() }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-xl border border-kk-border">
                                            <img src="{{ $att->previewUrl() }}" alt="{{ $att->original_name }}" class="max-h-56 w-full object-cover" loading="lazy">
                                        </a>
                                    @endif

                                    <a href="{{ $att->downloadUrl() }}" class="flex items-center gap-2 rounded-xl border border-kk-border/60 bg-kk-input px-2.5 py-2 text-xs hover:border-kk-accent/50 transition-colors">
                                        <svg class="h-4 w-4 shrink-0 text-kk-accent" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M15.621 4.379a3 3 0 00-4.242 0l-7 7a3 3 0 004.241 4.243h.001l.497-.5a.75.75 0 011.064 1.057l-.498.501-.002.002a4.5 4.5 0 01-6.364-6.364l7-7a4.5 4.5 0 016.368 6.36l-3.455 3.553A2.625 2.625 0 119.52 9.52l3.45-3.451a.75.75 0 111.061 1.06l-3.45 3.451a1.125 1.125 0 001.587 1.595l3.454-3.553a3 3 0 000-4.242z" clip-rule="evenodd" />
                                        </svg>
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate font-medium text-kk-text">{{ $att->original_name }}</p>
                                            <p class="text-[11px] text-kk-text-secondary kk-tabular">{{ $att->is_image ? 'IMG' : 'FILE' }} • {{ $att->humanSize() }}</p>
                                        </div>
                                    </a>
                                </div>
                            @endforeach

                            <div class="flex items-center justify-between gap-3 pt-0.5 text-[11px] text-kk-text-secondary">
                                <span>@if ($msg->edited_at)<span class="italic">Diedit</span>@endif</span>
                                <span class="kk-tabular">{{ $msg->created_at?->format('H.i') }}</span>
                            </div>
                            </div>
                            <button type="button" @click.stop="messageMenuOpen = !messageMenuOpen" aria-label="Menu aksi pesan" :aria-expanded="messageMenuOpen.toString()" class="kk-interactive before:absolute before:-inset-1.5 before:content-[''] absolute -right-1 -top-2 z-20 flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-kk-border bg-kk-card text-kk-text-secondary shadow-sm hover:text-kk-text">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 3a1.5 1.5 0 110 3 1.5 1.5 0 010-3zM10 8.5a1.5 1.5 0 110 3 1.5 1.5 0 010-3zM10 14a1.5 1.5 0 110 3 1.5 1.5 0 010-3z" /></svg>
                            </button>
                            <div x-cloak x-show="messageMenuOpen" x-transition class="absolute right-0 top-8 z-40 w-44 max-w-[calc(100vw-1.5rem)] rounded-xl border border-kk-border bg-kk-card p-1.5 text-xs text-kk-text shadow-lg">
                                    <button type="button" @click="messageMenuOpen = false" wire:click="setReplyTo({{ $msg->id }})" class="block w-full rounded-lg px-3 py-2 text-left hover:bg-kk-bg-secondary">{{ __('kaskelas.actions.reply') }}</button>
                                    @if ($isAdmin)
                                        <button type="button" @click="messageMenuOpen = false" wire:click="requestDeleteMessage({{ $msg->id }})" class="block w-full rounded-lg px-3 py-2 text-left text-kk-expense hover:bg-kk-bg-secondary">Hapus pesan</button>
                                        <button type="button" @click="messageMenuOpen = false" wire:click="togglePinMessage({{ $msg->id }})" class="block w-full rounded-lg px-3 py-2 text-left hover:bg-kk-bg-secondary">{{ $msg->pinned_at ? 'Lepas sematan' : 'Sematkan pesan' }}</button>
                                    @endif
                            </div>
                        </div>
                    </div>
                @endif
            @endforeach
        @endif
    </main>

    @if ($editingMessageId)
        <div class="fixed inset-0 z-[90] flex items-center justify-center p-4" x-data @keydown.escape.window="$wire.set('editingMessageId', null)">
            <div class="kk-modal-backdrop fixed inset-0" style="background-color: var(--kk-backdrop);"></div>
            <form wire:submit="saveEditedMessage" class="relative z-10 w-full max-w-sm rounded-2xl border border-kk-border bg-kk-card p-4 shadow-xl space-y-3">
                <h2 class="text-sm font-bold text-kk-text">Edit pesan</h2>
                <textarea wire:model="editingBody" rows="4" class="w-full rounded-xl border border-kk-border bg-kk-input p-3 text-sm text-kk-text"></textarea>
                <div class="grid grid-cols-2 gap-2"><x-ui.button variant="secondary" wire:click="$set('editingMessageId', null)">Batal</x-ui.button><x-ui.button type="submit">Simpan</x-ui.button></div>
            </form>
        </div>
    @endif

    @if ($pendingDeleteMessageId)
        <div class="fixed inset-0 z-[90] flex items-center justify-center p-4" role="dialog" aria-modal="true" x-data @keydown.escape.window="$wire.cancelDeleteMessage()">
            <div class="kk-modal-backdrop fixed inset-0" style="background-color: var(--kk-backdrop);" wire:click="cancelDeleteMessage"></div>
            <div class="kk-modal-panel relative z-10 w-full max-w-sm space-y-4 rounded-2xl border border-kk-border bg-kk-card p-4 shadow-xl">
                <div>
                    <h2 class="text-sm font-bold text-kk-text">Hapus pesan?</h2>
                    <p class="mt-1 text-xs text-kk-text-secondary">Pesan ini akan dihapus dari chat grup.</p>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <x-ui.button variant="secondary" wire:click="cancelDeleteMessage">Batal</x-ui.button>
                    <x-ui.button variant="danger" wire:click="confirmDeleteMessage">Hapus pesan</x-ui.button>
                </div>
            </div>
        </div>
    @endif

    @if ($readInfoMessage)
        <div class="fixed inset-0 z-[90] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="Info pesan" x-data @keydown.escape.window="$wire.closeReadInfo()">
            <div class="kk-modal-backdrop fixed inset-0" style="background-color: var(--kk-backdrop);" wire:click="closeReadInfo"></div>
            <div class="kk-modal-panel relative z-10 w-full max-w-sm overflow-hidden rounded-2xl border border-kk-border bg-kk-card shadow-xl">
                <div class="flex items-center justify-between gap-3 border-b border-kk-border px-4 py-3">
                    <div>
                        <h2 class="text-sm font-bold text-kk-text">Info pesan</h2>
                        <p class="text-xs text-kk-text-secondary">{{ $readers->count() }} anggota sudah melihat</p>
                    </div>
                    <button type="button" wire:click="closeReadInfo" class="flex h-9 w-9 items-center justify-center rounded-full text-kk-text-secondary hover:bg-kk-input" aria-label="Tutup">✕</button>
                </div>
                <div class="max-h-64 divide-y divide-kk-border/60 overflow-y-auto">
                    @forelse ($readers as $reader)
                        <div class="flex items-center justify-between gap-3 px-4 py-3 text-sm">
                            <span class="min-w-0 truncate font-medium text-kk-text">{{ $reader->user?->name ?? __('kaskelas.roles.member') }}</span>
                            <span class="shrink-0 text-xs text-kk-text-secondary">{{ $reader->last_read_at?->format('H.i') }}</span>
                        </div>
                    @empty
                        <p class="px-4 py-5 text-center text-xs text-kk-text-secondary">Belum ada anggota yang melihat pesan ini.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    {{-- Sticky Message Input Bar matching Stitch obrolan_grup --}}
    <div class="fixed inset-x-0 bottom-0 z-30 border-t border-kk-border/70 bg-kk-card pb-[max(0.5rem,env(safe-area-inset-bottom))]">
        <form wire:submit="sendMessage" class="mx-auto w-full max-w-lg lg:max-w-4xl space-y-2 px-3 py-2.5 sm:px-4">
            @if ($replyPreview)
                <div class="flex items-center justify-between gap-2 rounded-xl border border-kk-accent/35 bg-kk-input px-3 py-1.5 text-xs">
                    <div class="min-w-0">
                        <p class="font-semibold text-kk-accent">{{ __('kaskelas.chat.replying_to', ['name' => $replyPreview->sender?->name ?? __('kaskelas.roles.member')]) }}</p>
                        <p class="truncate text-kk-text-secondary">{{ $replyPreview->previewText() }}</p>
                    </div>
                    <button type="button" wire:click="clearReply" class="shrink-0 rounded-lg p-1 text-kk-text-secondary hover:text-kk-text cursor-pointer" aria-label="{{ __('kaskelas.chat.cancel_reply') }}">✕</button>
                </div>
            @endif

            @if ($imageFile || $attachmentFile)
                <div class="flex items-center justify-between gap-2 rounded-xl border border-kk-border bg-kk-elevated px-3 py-1.5 text-xs">
                    <span class="truncate font-semibold text-kk-text">
                        {{ $imageFile ? __('kaskelas.chat.image_prefix', ['name' => $imageFile->getClientOriginalName()]) : __('kaskelas.chat.file_prefix', ['name' => $attachmentFile->getClientOriginalName()]) }}
                    </span>
                    <button type="button" wire:click="clearAttachments" class="shrink-0 font-bold text-kk-expense hover:underline cursor-pointer">{{ __('kaskelas.actions.delete') }}</button>
                </div>
            @endif

            @if ($errors->has('imageFile') || $errors->has('attachmentFile') || $errors->has('body'))
                <p class="px-1 text-xs font-medium text-kk-expense">
                    {{ $errors->first('imageFile') ?: ($errors->first('attachmentFile') ?: $errors->first('body')) }}
                </p>
            @endif

            <div wire:loading wire:target="imageFile,attachmentFile" class="px-1 text-xs font-medium text-kk-accent">
                {{ __('kaskelas.chat.uploading') }}
            </div>

            <div class="flex items-center gap-2">
                <div
                    class="relative shrink-0"
                    x-data="{ attachMenuOpen: false }"
                    @click.outside="attachMenuOpen = false"
                    @keydown.escape.window="attachMenuOpen = false"
                >
                    <input
                        type="file"
                        x-ref="fileInput"
                        wire:model="attachmentFile"
                        class="sr-only"
                        accept=".pdf,.doc,.docx,.xls,.xlsx,.txt,.csv,.zip,.jpg,.jpeg,.png,.webp"
                    >
                    <input
                        type="file"
                        x-ref="imageInput"
                        wire:model="imageFile"
                        class="sr-only"
                        accept="image/jpeg,image/png,image/webp,image/gif"
                    >

                    <button
                        type="button"
                        @click="attachMenuOpen = !attachMenuOpen"
                        :aria-expanded="attachMenuOpen.toString()"
                        aria-haspopup="menu"
                        aria-label="{{ __('kaskelas.chat.attach_menu_aria') }}"
                        title="{{ __('kaskelas.chat.attach_menu_aria') }}"
                        :class="attachMenuOpen ? 'bg-kk-accent-soft text-kk-accent' : 'text-kk-text-secondary hover:bg-kk-input hover:text-kk-text'"
                        class="kk-interactive flex h-10 w-10 shrink-0 items-center justify-center rounded-full cursor-pointer focus-visible:outline-2 focus-visible:outline-kk-accent"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M15.621 4.379a3 3 0 00-4.242 0l-7 7a3 3 0 004.241 4.243h.001l.497-.5a.75.75 0 011.064 1.057l-.498.501-.002.002a4.5 4.5 0 01-6.364-6.364l7-7a4.5 4.5 0 016.368 6.36l-3.455 3.553A2.625 2.625 0 119.52 9.52l3.45-3.451a.75.75 0 111.061 1.06l-3.45 3.451a1.125 1.125 0 001.587 1.595l3.454-3.553a3 3 0 000-4.242z" clip-rule="evenodd" />
                        </svg>
                    </button>

                    <div
                        x-cloak
                        x-show="attachMenuOpen"
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                        x-transition:leave="transition ease-in duration-100"
                        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                        x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                        role="menu"
                        aria-label="{{ __('kaskelas.chat.attach_menu_aria') }}"
                        class="absolute bottom-full left-0 z-40 mb-2 w-64 max-w-[calc(100vw-2rem)] rounded-2xl border border-kk-border bg-kk-card p-1.5 text-kk-text kk-elevated-shadow"
                    >
                        <button
                            type="button"
                            role="menuitem"
                            @click="attachMenuOpen = false; $refs.imageInput.click()"
                            class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left transition-colors hover:bg-kk-bg-secondary cursor-pointer"
                        >
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-kk-accent-soft text-kk-accent" aria-hidden="true">
                                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M1 5.25A2.25 2.25 0 013.25 3h13.5A2.25 2.25 0 0119 5.25v9.5A2.25 2.25 0 0116.75 17H3.25A2.25 2.25 0 011 14.75v-9.5zm1.5 5.81v3.69c0 .414.336.75.75.75h13.5a.75.75 0 00.75-.75v-2.69l-2.22-2.219a.75.75 0 00-1.06 0l-1.91 1.909.47.47a.75.75 0 11-1.06 1.06L6.53 8.091a.75.75 0 00-1.06 0l-2.97 2.97zM12 7a1 1 0 11-2 0 1 1 0 012 0z" clip-rule="evenodd" />
                                </svg>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-xs font-semibold text-kk-text">{{ __('kaskelas.chat.attach_image') }}</span>
                                <span class="mt-0.5 block truncate text-[11px] text-kk-text-secondary">{{ __('kaskelas.chat.attach_image_desc') }}</span>
                            </span>
                        </button>

                        <button
                            type="button"
                            role="menuitem"
                            @click="attachMenuOpen = false; $refs.fileInput.click()"
                            class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left transition-colors hover:bg-kk-bg-secondary cursor-pointer"
                        >
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-kk-info-soft text-kk-info" aria-hidden="true">
                                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M4.5 2A1.5 1.5 0 003 3.5v13A1.5 1.5 0 004.5 18h11a1.5 1.5 0 001.5-1.5V7.621a1.5 1.5 0 00-.44-1.06l-4.12-4.122A1.5 1.5 0 0011.378 2H4.5zm2.25 8.5a.75.75 0 000 1.5h6.5a.75.75 0 000-1.5h-6.5zm0 3a.75.75 0 000 1.5h6.5a.75.75 0 000-1.5h-6.5z" clip-rule="evenodd" />
                                </svg>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-xs font-semibold text-kk-text">{{ __('kaskelas.chat.attach_file') }}</span>
                                <span class="mt-0.5 block truncate text-[11px] text-kk-text-secondary">{{ __('kaskelas.chat.attach_file_desc') }}</span>
                            </span>
                        </button>
                    </div>
                </div>

                <input
                    type="text"
                    wire:model="body"
                    aria-label="{{ __('kaskelas.chat.input_aria') }}"
                    placeholder="{{ __('kaskelas.chat.placeholder') }}"
                    class="min-h-[42px] min-w-0 flex-1 rounded-full border border-kk-border bg-kk-input px-4 py-2 text-sm text-kk-text placeholder:text-kk-text-muted focus:border-kk-accent focus:outline-none focus:ring-1 focus:ring-kk-accent"
                >

                <button
                    type="submit"
                    aria-label="{{ __('kaskelas.actions.send') }}"
                    wire:loading.attr="disabled"
                    wire:target="sendMessage,imageFile,attachmentFile"
                    class="kk-interactive flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-kk-accent text-kk-accent-contrast hover:bg-kk-accent-hover transition-colors disabled:opacity-55 cursor-pointer"
                >
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M3.105 2.289a.75.75 0 00-.826.95l1.414 4.925A1.5 1.5 0 005.135 9.25h6.115a.75.75 0 010 1.5H5.135a1.5 1.5 0 00-1.442 1.086l-1.414 4.926a.75.75 0 00.826.95 28.896 28.896 0 0015.293-7.154.75.75 0 000-1.115A28.897 28.897 0 003.105 2.289z" />
                    </svg>
                </button>
            </div>
        </form>
    </div>
</div>
