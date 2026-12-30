@props([
    'outgoing' => false,
    'sender' => null,
    'isAdmin' => false,
    'time' => '',
    'read' => false,
    'replyTo' => null,
    'attachment' => null,
])

<div class="flex w-full {{ $outgoing ? 'justify-end' : 'justify-start' }}">
    <div class="max-w-[85%] sm:max-w-[78%] space-y-1">
        @if (! $outgoing && $sender)
            <div class="flex items-center gap-1.5 px-1">
                <span class="text-xs font-semibold text-kk-text-secondary">{{ $sender }}</span>
                @if ($isAdmin)
                    <x-ui.badge variant="admin" size="xs">Admin</x-ui.badge>
                @endif
            </div>
        @endif

        <div
            class="rounded-2xl px-3.5 py-2.5 text-sm leading-relaxed kk-card-shadow {{ $outgoing
                ? 'rounded-br-md bg-kk-bubble-out text-kk-bubble-out-text'
                : 'rounded-bl-md border border-kk-border bg-kk-bubble-in text-kk-bubble-in-text' }}"
        >
            @if ($replyTo)
                <div class="mb-2 rounded-xl border-l-2 border-kk-accent px-2.5 py-1.5 text-xs {{ $outgoing ? 'bg-black/15 text-kk-bubble-out-muted' : 'bg-kk-bg-secondary text-kk-text-secondary' }}">
                    {{ $replyTo }}
                </div>
            @endif

            <p class="break-words">{{ $slot }}</p>

            @if ($attachment)
                <div class="mt-2 flex items-center gap-2 rounded-xl px-2.5 py-1.5 text-xs font-medium {{ $outgoing ? 'bg-black/15 text-kk-bubble-out-text' : 'border border-kk-border bg-kk-elevated text-kk-text' }}">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M15.621 4.379a3 3 0 00-4.242 0l-7 7a3 3 0 004.241 4.243h.001l.497-.5a.75.75 0 011.064 1.057l-.498.501-.002.002a4.5 4.5 0 01-6.364-6.364l7-7a4.5 4.5 0 016.368 6.36l-3.455 3.553A2.625 2.625 0 119.52 9.52l3.45-3.451a.75.75 0 111.061 1.06l-3.45 3.451a1.125 1.125 0 001.587 1.595l3.454-3.553a3 3 0 000-4.242z" clip-rule="evenodd" />
                    </svg>
                    <span class="truncate">{{ $attachment }}</span>
                </div>
            @endif

            <div class="mt-1 flex items-center justify-end gap-1 text-[10px] {{ $outgoing ? 'text-kk-bubble-out-muted' : 'text-kk-text-muted' }}">
                <span class="kk-tabular">{{ $time }}</span>
                @if ($outgoing && $read)
                    <span aria-label="Dibaca">✓✓</span>
                @endif
            </div>
        </div>
    </div>
</div>
