@php
    $number = preg_replace('/\D/', '', (string) config('tourcraft.whatsapp'));
    $email = config('tourcraft.email');
    $demo = $number ? "https://wa.me/{$number}?text=" . rawurlencode('Hello, I run a travel agency and would like a demo of Tour Craft.') : null;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
    <meta name="description" content="@yield('description')">
    <meta property="og:title" content="@yield('title')">
    <meta property="og:description" content="@yield('description')">
    <meta property="og:image" content="{{ asset('Images/site/packages.webp') }}">
    <link rel="icon" href="{{ asset('Images/brand.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=bricolage-grotesque:600,700|inter:400,500,600&display=swap">
    <style>
        :root { --ink: #0c2836; --muted: #4a6372; --line: #d5e1e7; --shallow: #eaf4f7; --sea: #0b6a94; --deep: #0a2f42; --go: #137a4b; }
        * { box-sizing: border-box; margin: 0; }
        html { scroll-behavior: smooth; }
        body { font: 400 1.0625rem/1.65 Inter, system-ui, sans-serif; color: var(--ink); background: #fff; }
        h1, h2, h3 { font-family: 'Bricolage Grotesque', Inter, system-ui, sans-serif; line-height: 1.12; text-wrap: balance; }
        h1 { font-size: clamp(2.25rem, 5.2vw, 3.75rem); letter-spacing: -.025em; }
        h2 { font-size: clamp(1.75rem, 3.4vw, 2.5rem); letter-spacing: -.02em; }
        h3 { font-size: 1.25rem; }
        a { color: var(--sea); }
        a:focus-visible { outline: 3px solid #f2a03d; outline-offset: 3px; border-radius: 4px; }
        img { max-width: 100%; height: auto; display: block; }
        .wrap { width: min(72rem, 100% - 2.5rem); margin-inline: auto; }
        .top { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding-block: 1.1rem; }
        .brand { display: flex; align-items: center; gap: .7rem; font: 700 1.25rem 'Bricolage Grotesque', Inter, sans-serif; color: var(--ink); text-decoration: none; }
        .brand img { height: 2.75rem; width: auto; }
        .button { display: inline-flex; align-items: center; justify-content: center; min-height: 3rem; padding: .7rem 1.4rem; border-radius: .6rem; font-weight: 600; text-decoration: none; border: 1.5px solid transparent; }
        .go { background: var(--go); color: #fff; }
        .go:hover { background: #0f653e; }
        .plain { border-color: var(--line); color: var(--ink); background: #fff; }
        .plain:hover { border-color: var(--sea); }
        .actions { display: flex; flex-wrap: wrap; gap: .8rem; }
        footer { border-top: 1px solid var(--line); padding-block: 2rem; color: var(--muted); font-size: .95rem; }
        footer .wrap { display: flex; flex-wrap: wrap; gap: .75rem 1.75rem; }
        footer a { color: inherit; }
        footer span { margin-right: auto; }
        @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } }
    </style>
    @yield('style')
</head>
<body>
    <header class="wrap top">
        <a class="brand" href="{{ route('site.home') }}"><img src="{{ asset('Images/brand.png') }}" alt="" width="44" height="44">Tour Craft</a>
        <a class="button plain" href="{{ url('/admin/login') }}">Log in</a>
    </header>
    <main>@yield('content')</main>
    <footer>
        <div class="wrap">
            <span>© {{ date('Y') }} Tour Craft</span>
            @if ($demo)<a href="{{ $demo }}">WhatsApp</a>@endif
            @if ($email)<a href="mailto:{{ $email }}">{{ $email }}</a>@endif
            <a href="{{ route('site.privacy') }}">Privacy</a>
            <a href="{{ route('site.terms') }}">Terms</a>
        </div>
    </footer>
</body>
</html>
