@extends('site.layout')
@section('style')
    <style>
        article { max-width: 44rem; padding-block: 2.5rem 5rem; }
        article h1 { font-size: clamp(2rem, 4vw, 2.75rem); }
        article h2 { font-size: 1.35rem; margin-top: 2.25rem; }
        article p, article ul { margin-top: .8rem; }
        article ul { padding-left: 1.2rem; }
        .date { color: var(--muted); }
    </style>
@endsection
@section('content')<div class="wrap"><article>@yield('text')</article></div>@endsection
