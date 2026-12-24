{{-- AiWazz Publish: shared layout of the public legal pages (no login, no JavaScript needed). --}}
@php($appName = config('app.name', 'AiWazz Publish'))
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} · {{ $appName }}</title>
        <meta name="description" content="{{ $description }}">
        <link rel="canonical" href="{{ rtrim(config('app.url'), '/').'/'.request()->path() }}">
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <meta name="theme-color" content="#2d36db">
        <meta property="og:title" content="{{ $title }} · {{ $appName }}">
        <meta property="og:image" content="{{ rtrim(config('app.url'), '/') }}/images/aiwazz/og-image.png">
        <script>
            if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
                document.documentElement.classList.add('dark');
            }
        </script>
        @vite(['resources/css/app.css'])
        <style>
            body { margin: 0; background: var(--canvas); color: var(--foreground); }
            .legal-shell { max-width: 52rem; margin: 0 auto; padding: 2rem 1rem 3rem; }
            .legal-header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; margin-bottom: 1.5rem; }
            .legal-brand { display: inline-flex; align-items: center; gap: .6rem; text-decoration: none; }
            .legal-brand img { height: 2rem; width: auto; }
            .legal-brand span { font-family: var(--font-heading); font-weight: 600; font-size: 1.05rem; color: var(--subtle-foreground); }
            .legal-brand .logo-dark { display: none; }
            .dark .legal-brand .logo-light { display: none; }
            .dark .legal-brand .logo-dark { display: inline; }
            .legal-nav { display: flex; flex-wrap: wrap; gap: .25rem; }
            .legal-nav a { padding: .4rem .75rem; border-radius: .5rem; font-size: .875rem; color: var(--muted-foreground); text-decoration: none; }
            .legal-nav a:hover { background: var(--accent); color: var(--foreground); }
            .legal-nav a[aria-current="page"] { background: var(--primary-subtle); color: var(--primary-text); font-weight: 600; }
            .legal-card { background: var(--card); border: 1px solid var(--border); border-radius: .875rem; padding: 2.5rem clamp(1.25rem, 4vw, 3rem); box-shadow: 0 1px 2px rgb(15 23 42 / .05); }
            .legal-card h1 { font-family: var(--font-heading); font-size: clamp(1.75rem, 3vw, 2.25rem); line-height: 1.2; letter-spacing: -.02em; margin: 0 0 .5rem; }
            .legal-card .legal-meta { color: var(--subtle-foreground); font-size: .875rem; margin: 0 0 2rem; }
            .legal-card h2 { font-family: var(--font-heading); font-size: 1.2rem; margin: 2.25rem 0 .75rem; padding-top: 1.25rem; border-top: 1px solid var(--border); }
            .legal-card h3 { font-size: 1rem; margin: 1.5rem 0 .5rem; }
            .legal-card p, .legal-card li { line-height: 1.7; font-size: .975rem; color: var(--foreground); }
            .legal-card p { margin: .75rem 0; }
            .legal-card ul, .legal-card ol { padding-inline-start: 1.4rem; margin: .75rem 0; }
            .legal-card ul { list-style: disc; }
            .legal-card ol { list-style: decimal; }
            .legal-card li::marker { color: var(--subtle-foreground); }
            .legal-card li { margin: .3rem 0; }
            .legal-card a { color: var(--primary-text); text-underline-offset: 3px; }
            .legal-card a:hover { color: var(--primary-text-hover); }
            .legal-note { background: var(--primary-subtle); border-radius: .625rem; padding: 1rem 1.25rem; margin: 1.25rem 0; }
            .legal-footer { margin-top: 2rem; font-size: .8125rem; color: var(--subtle-foreground); display: flex; flex-wrap: wrap; gap: .5rem 1rem; justify-content: space-between; }
            .legal-footer a { color: inherit; }
        </style>
    </head>
    <body class="font-sans antialiased">
        <div class="legal-shell">
            <header class="legal-header">
                <a class="legal-brand" href="{{ rtrim(config('app.url'), '/') }}/" aria-label="{{ $appName }}">
                    <img class="logo-light" src="/images/aiwazz/logo.webp" alt="AiWazz">
                    <img class="logo-dark" src="/images/aiwazz/logo-dark.webp" alt="AiWazz">
                    <span>Publish</span>
                </a>
                <nav class="legal-nav" aria-label="Legal">
                    <a href="{{ route('aiwazz.legal.privacy') }}" @if(request()->routeIs('aiwazz.legal.privacy')) aria-current="page" @endif>Privacy Policy</a>
                    <a href="{{ route('aiwazz.legal.terms') }}" @if(request()->routeIs('aiwazz.legal.terms')) aria-current="page" @endif>Terms of Service</a>
                    <a href="{{ route('aiwazz.legal.data-deletion') }}" @if(request()->routeIs('aiwazz.legal.data-deletion')) aria-current="page" @endif>Data Deletion</a>
                </nav>
            </header>

            <main class="legal-card" data-testid="legal-page">
                @yield('content')
            </main>

            <footer class="legal-footer">
                <span>&copy; {{ date('Y') }} RadhaMadhav WebStore LLP · {{ $appName }}</span>
                <span>
                    <a href="mailto:accounts@radhamadhavwebstore.com">accounts@radhamadhavwebstore.com</a> ·
                    <a href="https://wa.me/919167696213">WhatsApp</a> ·
                    Powered by open-source TryPost · <a href="https://github.com/Radhamadhavmeapi/trypost">Source code</a>
                </span>
            </footer>
        </div>
    </body>
</html>
