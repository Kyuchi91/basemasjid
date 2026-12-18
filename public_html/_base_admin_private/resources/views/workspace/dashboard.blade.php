@php($mobile = request()->routeIs('home.mobile'))
<!DOCTYPE html>
<html lang="en" data-theme="sakura" data-workspace-view="{{ $mobile ? 'mobile' : 'full' }}" data-mobile-workspace="{{ route('home.mobile') }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>{{ config('app.name') }}</title>
<script>
(() => {
    const root = document.documentElement;
    const key = 'base-admin-workspace-view';
    const layout = new URLSearchParams(location.search).get('layout');
    const full = layout === 'full';
    let preference;
    try {
        if (layout === root.dataset.workspaceView) {
            localStorage.setItem(key, full ? 'full' : 'mobile');
        }
        preference = localStorage.getItem(key);
    } catch {
        // The view switch still works if browser storage is unavailable.
    }
    if (root.dataset.workspaceView === 'full' && !full
        && (preference === 'mobile' || (!preference && matchMedia('(max-width: 700px)').matches))) {
        location.replace(root.dataset.mobileWorkspace + location.hash);
    }
})();
</script>
<link rel="manifest" href="/app.webmanifest">
<link rel="icon" type="image/png" sizes="192x192" href="/art/mosque-launcher-192.png">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="invoice-url" content="{{ route('invoices.issue') }}">
<meta name="workspace-url" content="{{ route('workspace.data') }}">
<meta name="backup-url" content="{{ route('backup.download') }}">
<meta name="login-url" content="{{ route('login') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@600;800&family=Silkscreen:wght@700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/workspace/styles.css?v={{ config('app.asset_revision') }}-credit">
<link rel="stylesheet" href="/workspace/document-output.css?v={{ config('app.asset_revision') }}">
<link rel="stylesheet" href="/workspace/assistant.css?v={{ config('app.asset_revision') }}">
</head>
<body>
<div class="app">
  <aside class="side" id="side">
    <div class="side-content">
      <div class="logo"><img data-i="mosque" alt="" style="width:46px"> <span>{{ config('app.name') }}</span></div>
      @include('navigation', ['workspaceNav' => true])
    </div>
    <footer class="side-footer">
      <div class="me"><div class="av">AD</div><div>{{ Auth::user()->name }}<small>{{ Auth::user()->email }}</small></div></div>
      <form method="post" action="{{ route('logout') }}">
        @csrf
        <button class="side-logout" type="submit">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h5m5-4 4-4-4-4m-7 4h11"/></svg>
          Log out
        </button>
      </form>
    </footer>
  </aside>
  <div class="scrim" id="scrim"></div>
  <main class="main">
    @if ($mobile)
    <header class="mobile-workspace-header no-print">
      <a class="mobile-workspace-brand" href="#launcher"><img data-i="mosque" alt=""> <span>{{ config('app.name') }}</span></a>
      <a class="workspace-switch" href="{{ route('home', ['layout' => 'full']) }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h16v12H4zM8 20h8m-4-4v4"/></svg>
        <span>Full view</span>
      </a>
      @include('workspace.assistant-button')
    </header>
    <a id="mobile-menu-link" class="mobile-menu-link no-print" href="#launcher" hidden><span aria-hidden="true">←</span> <span>Main menu</span></a>
    @endif
    <div class="top">
      <button class="ico menu" id="menu" aria-controls="side" aria-expanded="false" aria-label="Open menu">☰</button>
      <div class="crumb">Dashboard<i>/</i><b id="crumb">Overview</b></div>
      
      
      <div class="seg lang" role="group" aria-label="Language"><button data-l="en">EN</button><button data-l="ms">BM</button></div>
      @unless ($mobile)<a class="workspace-switch" href="{{ route('home.mobile', ['layout' => 'mobile']) }}">Mobile view</a>@endunless
      <button class="ico" id="bell" aria-label="Notifications"><img data-i="notification" alt="" style="width:22px;vertical-align:middle"></button>
      @unless ($mobile)
      @include('workspace.assistant-button')
      @endunless
    </div>
    <div id="view"><p class="workspace-loading" role="status">Loading the workspace…</p></div>
    @if ($mobile)
    <div class="mobile-workspace-tools no-print">
      <div class="seg lang" role="group" aria-label="Language"><button data-l="en">EN</button><button data-l="ms">BM</button></div>
      <button class="ico" type="button" data-act="mobile-notifications" aria-label="Notifications"><img data-i="notification" alt="" width="22"></button>
      <form method="post" action="{{ route('logout') }}">@csrf<button class="workspace-switch" type="submit">Log out</button></form>
    </div>
    @endif
    <footer class="site-credit no-print">Made for busy workdays by <a href="https://www.temankomputer.my">Teman Komputer</a>.</footer>
  </main>
</div>
<dialog id="dlg"></dialog><dialog id="ddlg" class="wide"></dialog>
<div id="toast" role="status"></div>
@include('workspace.assistant')
@foreach (['config', 'utils', 'state', 'i18n', 'images', 'document-output', 'docs', 'forms', 'assistant', 'views', 'workspace', 'app'] as $script)
<script src="/workspace/{{ $script }}.js?v={{ config('app.asset_revision') }}"></script>
@endforeach
</body>
</html>
