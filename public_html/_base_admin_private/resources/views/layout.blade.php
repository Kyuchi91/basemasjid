<!doctype html>
<html lang="en" data-theme="{{ $branding['theme'] ?? 'sakura' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="manifest" href="/app.webmanifest">
    <link rel="icon" type="image/png" sizes="192x192" href="/art/launcher-192.png">
    <title>@yield('title') · {{ $branding['company'] ?? config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('base.css') }}">
    <link rel="stylesheet" href="{{ asset('app.css') }}">
    <script src="{{ asset('app.js') }}" defer></script>
    @stack('document-output')
</head>
<body>
@auth
    <div class="book-shell">
        <aside class="book-side">
            <a class="brand" href="{{ route('home') }}">
                <img src="{{ asset('art/castle.png') }}" alt="" width="48" height="48">
                <b>{{ $branding['company'] }}</b>
            </a>
            <nav aria-label="Main navigation">
                @foreach ([
                    ['home', 'home', 'Overview'], ['invoices', 'package', 'Invoices'],
                    ['suppliers', 'customers', 'Suppliers'], ['journal', 'coins', 'Journal'],
                    ['accounts', 'product-tag', 'Accounts'], ['reports', 'reports', 'Reports'],
                    ['settings', 'settings', 'Settings'],
                ] as [$route, $icon, $label])
                    @php($current = request()->routeIs($route, $route.'.*'))
                    <a href="{{ route($route) }}" @if ($current) aria-current="page" @endif>
                        <img src="{{ asset('art/'.$icon.'.png') }}" alt="" width="24" height="24">{{ $label }}
                    </a>
                @endforeach
            </nav>
            <img class="book-bonsai" src="{{ asset('art/bonsai.png') }}" alt="" width="90" height="90">
        </aside>
        <main class="book-main">
            <header class="book-top">
                <button class="btn alt book-menu" type="button" data-menu aria-expanded="false">Menu</button>
                <span>{{ auth()->user()->name }}</span>
                <form method="post" action="{{ route('logout') }}">@csrf<button class="btn alt sm" type="submit">Log out</button></form>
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
