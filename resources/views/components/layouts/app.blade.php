@props([
    'title' => 'KasKelas',
])

@php
    $authUser = auth()->user();
    $serverTheme = $authUser?->theme_preference ?? session('kaskelas_theme');
    $a11y = $authUser?->accessibilitySettings() ?? [
        'text_scale' => 'normal',
        'high_contrast' => false,
        'reduce_motion' => false,
    ];
@endphp

<!DOCTYPE html>
<html
    lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    data-theme="light"
    data-text-scale="{{ $a11y['text_scale'] }}"
    data-high-contrast="{{ $a11y['high_contrast'] ? 'true' : 'false' }}"
    data-reduce-motion="{{ $a11y['reduce_motion'] ? 'true' : 'false' }}"
    @if($serverTheme) data-server-theme="{{ $serverTheme }}" @endif
>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#ECF6F0">

        <title>{{ $title }}</title>

        {{-- Synchronous light-theme initialization before first paint. --}}
        <script>
            (function () {
                var valid = ['dark', 'light', 'system'];
                var root = document.documentElement;
                var serverMode = root.getAttribute('data-server-theme');
                var mode = 'light';

                try {
                    var stored = localStorage.getItem('kaskelas_theme');
                    if (serverMode && valid.indexOf(serverMode) !== -1) {
                        mode = serverMode;
                        localStorage.setItem('kaskelas_theme', mode);
                    } else if (stored && valid.indexOf(stored) !== -1) {
                        mode = stored;
                    } else {
                        var match = document.cookie.match(/(?:^|; )kaskelas_theme=([^;]*)/);
                        if (match && valid.indexOf(decodeURIComponent(match[1])) !== -1) {
                            mode = decodeURIComponent(match[1]);
                        }
                    }
                } catch (e) {}

                var resolved = mode === 'system'
                    ? (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')
                    : mode;

                root.classList.toggle('dark', resolved === 'dark');
                root.dataset.theme = resolved;
                root.dataset.themeMode = mode;

                var metaTheme = document.querySelector('meta[name="theme-color"]');
                if (metaTheme) {
                    metaTheme.setAttribute('content', resolved === 'dark' ? '#111827' : '#ECF6F0');
                }
            })();
        </script>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link
            href="https://fonts.googleapis.com/css2?family=Radio+Canada+Big:wght@400;500;600;700&family=Red+Hat+Display:wght@500;600;700&family=Spline+Sans+Mono:wght@400;500;600&display=swap"
            rel="stylesheet"
            media="print"
            onload="this.media='all'"
        />

        @livewireStyles
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-dvh bg-kk-bg text-kk-text antialiased selection:bg-kk-accent-soft selection:text-kk-accent">
        <x-ui.toast />

        {{ $slot }}

        @livewireScripts
    </body>
</html>
