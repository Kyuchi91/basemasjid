<!doctype html>
<html lang="ms">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#182d46">
<title>@yield('title', 'POS Gerai') · Base Admin</title>
<link rel="icon" href="/art/castle.png" type="image/png">
<link rel="stylesheet" href="/base.css">
<link rel="stylesheet" href="/workspace/stall-pos.css?v={{ config('app.asset_revision') }}">
@stack('document-output')
@stack('scripts')
</head>
<body>
<div class="book-shell">
<header class="mast"><div class="mast-inner">
    <div class="brand"><img src="{{ $logo ?? '/art/castle.png' }}" alt=""><div>{{ $branding['company'] ?? $company ?? 'Base Admin' }}<small>POS GERAI</small></div></div>
    @if (auth()->user()?->role === 'admin')
      <a class="mode logout admin-return" href="{{ route('home') }}">Ke Admin</a>
    @elseif (auth()->user()?->role === 'pos')
      <form method="post" action="{{ route('pos.logout') }}">@csrf<button type="submit" class="mode logout">Log keluar</button></form>
    @endif
</div></header>
@yield('content')
</div>
</body>
</html>
