@extends('layout')
@section('title', 'Penyata Bulanan')
@push('document-output')
    <link rel="stylesheet" href="/workspace/document-output.css?v={{ config('app.asset_revision') }}">
    <script src="/workspace/document-output.js?v={{ config('app.asset_revision') }}" defer></script>
@endpush
@section('content')
    @php
        $money = fn ($sen) => \App\Domain\Money::decimal((int) $sen, true);
        $date = fn ($day) => \Carbon\CarbonImmutable::parse($day)->format('d/m/Y');
        $accounts = [\App\Domain\Books::BANK => 'Bank', \App\Domain\Books::CASH => 'Tunai'];
        $filename = 'Penyata-Bulanan-'.$month.'-'.$accounts[$account];
    @endphp
    <div class="book-heading no-print" lang="ms">
        <a class="btn alt" href="{{ route('transactions', ['month' => $month]) }}">Kembali ke Transaksi</a>
        <div class="book-actions">
            <button class="btn" type="button" data-document-download="{{ $filename }}">Muat Turun PDF (A4)</button>
            <button class="btn alt" type="button" data-print>Cetak</button>
        </div>
    </div>
    <section class="panel no-print" lang="ms">
        <form method="get" action="{{ route('reports.monthly-statement') }}" class="book-fields">
            <label>Bulan <input type="month" name="month" value="{{ $month }}" placeholder="YYYY-MM" pattern="[0-9]{4}-[0-9]{2}" required></label>
            <label>Akaun
                <select name="account">
                    @foreach ($accounts as $code => $label)
                        <option value="{{ $code }}" @selected((string) $code === (string) $account)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <button class="btn" type="submit">Papar Penyata</button>
        </form>
    </section>
    <article class="panel book-invoice book-statement statement-document" aria-label="Butiran penyata" lang="ms">
        <header class="book-heading statement-header"><div>
            <p class="sub">{{ $branding['company'] }}</p>
            <h1>Penyata Bulanan</h1>
            <p class="sub">Akaun {{ $accounts[$account] }} · {{ $date($from) }} – {{ $date($to) }}</p>
        </div></header>
        <div class="book-table" tabindex="0" role="region" aria-label="Jadual transaksi">
            <table>
                <thead>
                    <tr><th scope="col">Tarikh</th><th scope="col">Butiran</th><th scope="col">Masuk (RM)</th><th scope="col">Keluar (RM)</th><th scope="col">Baki (RM)</th></tr>
                </thead>
                <tbody>
                    <tr class="book-total"><td>{{ $date($from) }}</td><th scope="row">Baki Awal</th><td>—</td><td>—</td><td>{{ $money($opening) }}</td></tr>
                    @forelse ($entries as $entry)
                        <tr>
                            <td>{{ $date($entry->posted_on) }}</td><td>{{ $entry->memo }}</td>
                            <td>{{ $entry->received ? $money($entry->received) : '—' }}</td>
                            <td>{{ $entry->paid ? $money($entry->paid) : '—' }}</td>
                            <td>{{ $money($entry->balance) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Tiada transaksi untuk bulan ini.</td></tr>
                    @endforelse
                    <tr class="book-total"><td>{{ $date($to) }}</td><th scope="row">Baki Akhir</th><td>{{ $money($entries->sum('received')) }}</td><td>{{ $money($entries->sum('paid')) }}</td><td>{{ $money($closing) }}</td></tr>
                </tbody>
            </table>
        </div>
        <p class="sub">Penyata ini dijana daripada catatan dalam Base Masjid.</p>
    </article>
@endsection
