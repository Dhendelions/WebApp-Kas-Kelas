@props([
    'name',
    'description' => null,
    'avatarSrc' => null,
    'href',
])

<a
    href="{{ $href }}"
    {{ $attributes->merge(['class' => 'kk-interactive group flex min-h-24 items-center gap-3.5 rounded-2xl border border-kk-border/70 bg-kk-card p-4 shadow-xs transition duration-200 hover:-translate-y-0.5 hover:border-kk-accent/50 hover:shadow-md active:scale-[0.99] focus-visible:outline-2 focus-visible:outline-kk-accent']) }}
>
    <x-ui.avatar :name="$name" :src="$avatarSrc" size="lg" class="shrink-0" />

    <div class="min-w-0 flex-1 space-y-1">
        <h3 class="truncate text-sm font-bold text-kk-text transition-colors group-hover:text-kk-accent">{{ $name }}</h3>
        <p class="line-clamp-2 text-xs leading-relaxed text-kk-text-secondary">
            {{ filled($description) ? $description : __('kaskelas.home.group_no_description') }}
        </p>
    </div>

    <svg class="h-4 w-4 shrink-0 text-kk-text-muted transition-transform group-hover:translate-x-0.5 group-hover:text-kk-accent" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
        <path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.17 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" />
    </svg>
</a>
