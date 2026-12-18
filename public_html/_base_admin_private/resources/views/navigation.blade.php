@php
    $isWorkspace = $workspaceNav ?? false;
    $transactionStatement = request()->routeIs('reports.monthly-statement', 'reports.income-statement', 'reports.expense-statement', 'reports.friday-statement')
        || (request()->routeIs('reports.annual-statement') && !empty($transactionsMonth));
    $items = [
        ['overview', 'home', 'Overview', 'Ringkasan', ['home', 'home.mobile', 'ledger.*']],
        ['income', 'coins', 'Income', 'Pendapatan', ['receipts.*', 'invoices', 'invoices.*']],
        ['expenses', 'package', 'Expenses', 'Perbelanjaan', ['vouchers.*', 'suppliers', 'suppliers.*']],
        ['transactions', 'coins', 'Transactions', 'Transaksi', ['transactions', 'journal', 'journal.*']],
        ['reports', 'reports', 'Reports', 'Laporan', ['reports', 'reports.*']],
        ['preferences', 'settings', 'Settings', 'Tetapan', ['settings', 'settings.*', 'accounts', 'accounts.*', 'bank-accounts', 'bank-accounts.*']],
    ];
@endphp
<nav @if ($isWorkspace) class="nav" id="nav" @endif aria-label="Menu utama">
    @foreach ($items as [$id, $icon, $english, $malay, $routes])
        @php
            $href = ($isWorkspace ? '' : route('home')).'#'.$id;
            $label = $isWorkspace ? $english : $malay;
            $active = !$isWorkspace && ($transactionStatement ? $id === 'transactions' : request()->routeIs(...$routes));
        @endphp
        <a href="{{ $href }}" data-nav="{{ $id }}" data-label="{{ $label }}" @if ($active) aria-current="page" @endif>
            <img @if ($isWorkspace) class="ni" data-i="{{ $icon }}" @endif src="{{ asset('art/'.$icon.'.png') }}" alt="" width="24" height="24">{{ $label }}
        </a>
    @endforeach
</nav>
