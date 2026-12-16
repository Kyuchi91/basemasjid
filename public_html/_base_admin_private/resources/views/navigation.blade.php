@php
    $isWorkspace = $workspaceNav ?? false;
    $items = [
        ['overview', 'home', 'Overview', 'Ringkasan', ['home', 'home.mobile', 'ledger.*']],
        ['income', 'coins', 'Income', 'Pendapatan', ['receipts.*', 'invoices', 'invoices.*']],
        ['expenses', 'package', 'Expenses', 'Perbelanjaan', ['vouchers.*', 'suppliers', 'suppliers.*']],
        ['transactions', 'coins', 'Transactions', 'Transaksi', ['transactions', 'journal', 'journal.*']],
        ['reports', 'reports', 'Reports', 'Laporan', ['reports', 'reports.*']],
        ['assistant', 'reports', 'AI assistant', 'Pembantu AI', []],
        ['preferences', 'settings', 'Settings', 'Tetapan', ['settings', 'settings.*', 'accounts', 'accounts.*', 'bank-accounts', 'bank-accounts.*']],
    ];
@endphp
<nav @if ($isWorkspace) class="nav" id="nav" @endif aria-label="Menu utama">
    @foreach ($items as [$id, $icon, $english, $malay, $routes])
        @php
            $href = ($isWorkspace ? '' : route('home')).'#'.$id;
            $label = $isWorkspace ? $english : $malay;
        @endphp
        <a href="{{ $href }}" data-nav="{{ $id }}" data-label="{{ $label }}" @if (!$isWorkspace && $routes && request()->routeIs(...$routes)) aria-current="page" @endif>
            <img @if ($isWorkspace) class="ni" data-i="{{ $icon }}" @endif src="{{ asset('art/'.$icon.'.png') }}" alt="" width="24" height="24">{{ $label }}
        </a>
    @endforeach
</nav>
