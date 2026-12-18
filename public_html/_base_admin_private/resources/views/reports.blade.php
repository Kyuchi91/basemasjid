@extends('layout')
@section('title', 'Laporan')
@section('content')
    @php
        $money = fn ($value) => \App\Domain\Money::decimal((int) $value, true);
        $income = $rows->where('type', 'income');
        $expenses = $rows->where('type', 'expense');
        $revenue = -$income->sum('activity');
        $spent = $expenses->sum('activity');
        $balanceGroups = [
            ['Aset', $rows->where('type', 'asset'), 1],
            ['Liabiliti', $rows->where('type', 'liability'), -1],
            ['Akaun ekuiti', $rows->where('type', 'equity'), -1],
        ];
        $earnings = -$income->sum('balance') - $expenses->sum('balance');
        $liabilitiesAndEquity = -$rows->whereIn('type', ['liability', 'equity'])->sum('balance') + $earnings;
        $debits = $rows->sum(fn ($row) => max(0, $row->balance));
        $credits = $rows->sum(fn ($row) => max(0, -$row->balance));
    @endphp
    <div class="book-heading"><div><h1>Laporan</h1><p class="sub">{{ $branding['company'] }} · RM</p></div>
        <div class="book-actions no-print">
            <a class="btn alt" href="{{ route('reports.monthly-statement', ['month' => substr($to, 0, 7)]) }}">Penyata Bulanan</a>
            <a class="btn alt" href="{{ route('reports.friday-statement', ['month' => substr($to, 0, 7)]) }}">Penyata Kutipan Jumaat</a>
            <button class="btn alt" type="button" data-print>Cetak laporan</button>
        </div>
    </div>
    <section class="panel no-print">
        <form action="{{ route('reports') }}" method="get" class="book-fields">
            <label>Tarikh mula penyata pendapatan<input name="from" type="date" value="{{ $from }}"></label>
            <label>Tarikh akhir<input name="to" type="date" value="{{ $to }}" required></label>
            <button class="btn" type="submit">Papar laporan</button>
        </form>
        <p class="sub">Imbangan duga dan penyata kedudukan kewangan merangkumi semua catatan sehingga tarikh akhir.</p>
    </section>
    <div class="book-grid">
        <section class="panel book-report">
            <h2>Penyata Pendapatan</h2>
            <p class="sub">{{ $from ? $from.' hingga '.$to : 'Sehingga '.$to }}</p>
            <div class="book-table"><table>
                <thead><tr><th>Akaun</th><th>RM</th></tr></thead>
                <tbody>
                    @foreach ($income->merge($expenses)->where('activity', '!=', 0) as $row)
                        <tr><td>{{ $row->name }}</td><td>{{ $money($row->type === 'income' ? -$row->activity : $row->activity) }}</td></tr>
                    @endforeach
                    <tr><td>Jumlah pendapatan</td><td>{{ $money($revenue) }}</td></tr>
                    <tr><td>Jumlah perbelanjaan</td><td>{{ $money($spent) }}</td></tr>
                    <tr class="book-total"><th scope="row">Lebihan / (Kurangan)</th><td>{{ $money($revenue - $spent) }}</td></tr>
                </tbody>
            </table></div>
        </section>
        <section class="panel book-report">
            <h2>Penyata Kedudukan Kewangan</h2>
            <p class="sub">Pada {{ $to }}</p>
            <div class="book-table"><table>
                <thead><tr><th>Akaun</th><th>RM</th></tr></thead>
                <tbody>
                    @foreach ($balanceGroups as [$label, $group, $sign])
                        <tr class="book-total"><th scope="row">{{ $label }}</th><td>{{ $money($sign * $group->sum('balance')) }}</td></tr>
                        @foreach ($group->where('balance', '!=', 0) as $row)
                            <tr><td>{{ $row->name }}</td><td>{{ $money($sign * $row->balance) }}</td></tr>
                        @endforeach
                    @endforeach
                    <tr><td>Lebihan terkumpul</td><td>{{ $money($earnings) }}</td></tr>
                    <tr class="book-total"><th scope="row">Liabiliti dan ekuiti</th><td>{{ $money($liabilitiesAndEquity) }}</td></tr>
                </tbody>
            </table></div>
        </section>
    </div>
    <section class="panel book-report" id="trial-balance">
        <h2>Imbangan Duga</h2>
        <p class="sub">Pada {{ $to }}</p>
        <div class="book-table">
            <table>
                <thead><tr><th>Akaun</th><th>Debit (RM)</th><th>Kredit (RM)</th></tr></thead>
                <tbody>
                    @foreach ($rows->where('balance', '!=', 0) as $row)
                        <tr><td>{{ $row->code }} · {{ $row->name }}</td>
                            <td>{{ $row->balance > 0 ? $money($row->balance) : '—' }}</td>
                            <td>{{ $row->balance < 0 ? $money(-$row->balance) : '—' }}</td></tr>
                    @endforeach
                    <tr class="book-total"><th scope="row">Jumlah</th><td>{{ $money($debits) }}</td><td>{{ $money($credits) }}</td></tr>
                </tbody>
            </table>
        </div>
    </section>
@endsection
