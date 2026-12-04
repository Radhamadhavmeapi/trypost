@php($theme = data_get($page, 'props.auth.user.theme', 'light'))
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $htmlDir ?? 'ltr' }}" data-theme="{{ $theme }}" @class(['dark' => $theme === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @includeWhen(data_get($page, 'props.tracking'), 'partials.gtm')
        @include('partials.affonso')

        {{-- Resolves the "system" theme before the first paint and follows the
             OS setting while the page is open. Explicit themes are rendered by
             the server; resources/js/preferences.ts keeps both in step. --}}
        <script>
            (function () {
                var root = document.documentElement;
                var media = window.matchMedia('(prefers-color-scheme: dark)');
                var apply = function () {
                    if (root.dataset.theme === 'system') {
                        root.classList.toggle('dark', media.matches);
                    }
                };
                apply();
                media.addEventListener('change', apply);
            })();
        </script>

        {{-- Inline page-paint background. Matches `--background` so the
             first paint doesn't flash before CSS loads. --}}
        <style>
            html {
                background-color: #f4f6fb;
                color-scheme: light;
            }

            html.dark {
                background-color: #0a0a0b;
                color-scheme: dark;
            }
        </style>

        <title data-inertia>{{ config('app.name', 'AiWazz Publish') }}</title>

        {{-- AiWazz Publish: favicon set, app manifest and link previews from the brand kit. --}}
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="icon" href="/favicon-32x32.png" sizes="32x32" type="image/png">
        <link rel="icon" href="/favicon-16x16.png" sizes="16x16" type="image/png">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <link rel="mask-icon" href="/safari-pinned-tab.svg" color="#2d36db">
        <link rel="manifest" href="/site.webmanifest">
        <meta name="theme-color" content="#2d36db">
        <meta name="description" content="{{ config('app.name', 'AiWazz Publish') }}: plan, schedule and publish your social posts.">
        <meta property="og:site_name" content="{{ config('app.name', 'AiWazz Publish') }}">
        <meta property="og:title" content="{{ config('app.name', 'AiWazz Publish') }}">
        <meta property="og:image" content="{{ asset('images/aiwazz/og-image.png') }}">
        <meta name="twitter:card" content="summary_large_image">

        {{-- Fonts are self-hosted (resources/css/fonts.css): Inter (UI), Poppins (headings), JetBrains Mono (code). --}}

        @vite(['resources/css/app.css', 'resources/js/app.ts'])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @includeWhen(data_get($page, 'props.tracking'), 'partials.gtm-noscript')
        @inertia
    </body>
</html>
