@extends('layout')
@section('title', 'Reports')
@section('content')
    @php
        $money = fn ($value) => \App\Domain\Money::decimal((int) $value, true);
        $income = $rows->where('type', 'income');
        $expenses = $rows->where('type', 'expense');
        $revenue = -$income->sum('activity');
        $spent = $expenses->sum('activity');
        $balanceGroups = [
            ['Assets', $rows->where('type', 'asset'), 1],
            ['Liabilities', $rows->where('type', 'liability'), -1],
            ['Equity accounts', $rows->where('type', 'equity'), -1],
        ];
        $earnings = -$income->sum('balance') - $expenses->sum('balance');
        $liabilitiesAndEquity = -$rows->whereIn('type', ['liability', 'equity'])->sum('balance') + $earnings;
        $debits = $rows->sum(fn ($row) => max(0, $row->balance));
        $credits = $rows->sum(fn ($row) => max(0, -$row->balance));
    @endphp
    <div class="book-heading"><div><h1>Reports</h1><p class="sub">{{ $branding['company'] }} · MYR</p></div>
        <div class="book-actions no-print">
            <a class="btn alt" href="{{ route('reports.monthly-statement') }}">Monthly statement</a>
            <a class="btn alt" href="{{ route('reports.friday-statement') }}">Penyata Kutipan Jumaat</a>
            <button class="btn alt" type="button" data-print>Print reports</button>
        </div>
    </div>
    <section class="panel no-print">
        <form action="{{ route('reports') }}" method="get" class="book-fields">
            <label>Profit and loss start date<input name="from" type="date" value="{{ $from }}"></label>
            <label>End date<input name="to" type="date" value="{{ $to }}" required></label>
            <button class="btn" type="submit">Apply dates</button>
        </form>
        <p class="sub">Trial balance and balance sheet include all entries through the end date.</p>
    </section>
    <div class="book-grid">
        <section class="panel book-report">
            <h2>Profit and loss</h2>
            <p class="sub">{{ $from ? $from.' to '.$to : 'Through '.$to }}</p>
            <div class="book-table"><table>
                <thead><tr><th>Account</th><th>MYR</th></tr></thead>
                <tbody>
                    @foreach ($income->merge($expenses)->where('activity', '!=', 0) as $row)
                        <tr><td>{{ $row->name }}</td><td>{{ $money($row->type === 'income' ? -$row->activity : $row->activity) }}</td></tr>
                    @endforeach
                    <tr><td>Total income</td><td>{{ $money($revenue) }}</td></tr>
                    <tr><td>Total expenses</td><td>{{ $money($spent) }}</td></tr>
                    <tr class="book-total"><th scope="row">Net profit / (loss)</th><td>{{ $money($revenue - $spent) }}</td></tr>
                </tbody>
            </table></div>
        </section>
        <section class="panel book-report">
            <h2>Balance sheet</h2>
            <p class="sub">As at {{ $to }}</p>
            <div class="book-table"><table>
                <thead><tr><th>Account</th><th>MYR</th></tr></thead>
                <tbody>
                    @foreach ($balanceGroups as [$label, $group, $sign])
                        <tr class="book-total"><th scope="row">{{ $label }}</th><td>{{ $money($sign * $group->sum('balance')) }}</td></tr>
                        @foreach ($group->where('balance', '!=', 0) as $row)
                            <tr><td>{{ $row->name }}</td><td>{{ $money($sign * $row->balance) }}</td></tr>
                        @endforeach
                    @endforeach
                    <tr><td>Cumulative earnings</td><td>{{ $money($earnings) }}</td></tr>
                    <tr class="book-total"><th scope="row">Liabilities and equity</th><td>{{ $money($liabilitiesAndEquity) }}</td></tr>
                </tbody>
            </table></div>
        </section>
    </div>
    <section class="panel book-report">
        <h2>Trial balance</h2>
        <p class="sub">As at {{ $to }}</p>
        <div class="book-table">
            <table>
                <thead><tr><th>Account</th><th>Debit (MYR)</th><th>Credit (MYR)</th></tr></thead>
                <tbody>
                    @foreach ($rows->where('balance', '!=', 0) as $row)
                        <tr><td>{{ $row->code }} · {{ $row->name }}</td>
                            <td>{{ $row->balance > 0 ? $money($row->balance) : '—' }}</td>
                            <td>{{ $row->balance < 0 ? $money(-$row->balance) : '—' }}</td></tr>
                    @endforeach
                    <tr class="book-total"><th scope="row">Total</th><td>{{ $money($debits) }}</td><td>{{ $money($credits) }}</td></tr>
                </tbody>
            </table>
        </div>
    </section>
@endsection
