<!doctype html>
<html lang="ms" data-theme="{{ $branding['theme'] ?? 'sakura' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="manifest" href="/app.webmanifest">
    <link rel="icon" type="image/png" sizes="192x192" href="/art/mosque-launcher-192.png">
    <title>@yield('title') · {{ $branding['company'] ?? config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('base.css') }}?v={{ config('app.asset_revision') }}">
    <link rel="stylesheet" href="{{ asset('app.css') }}?v={{ config('app.asset_revision') }}">
    <script src="{{ asset('app.js') }}" defer></script>
    @stack('document-output')
</head>
<body>
@auth
    <div class="book-shell">
        <aside class="book-side">
            <a class="brand" href="{{ route('home') }}">
                <img src="{{ data_get(json_decode($branding['workspace'] ?? '{}', true), 'logo') ?: asset('art/mosque.png') }}" alt="" width="48" height="48">
                <b>{{ $branding['company'] }}</b>
            </a>
            @include('navigation')
        </aside>
        <main class="book-main">
            <header class="book-top">
                <button class="btn alt book-menu" type="button" data-menu aria-expanded="false">Menu</button>
                <span>{{ auth()->user()->name }}</span>
                <form method="post" action="{{ route('logout') }}">@csrf<button class="btn alt sm" type="submit">Log keluar</button></form>
            </header>
            @include('messages')
            @yield('content')
        </main>
    </div>
@else
    <main class="book-login">
        @include('messages')
        @yield('content')
    </main>
@endauth
</body>
</html>
