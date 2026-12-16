@extends('layout')
@section('title', 'Penyata Kutipan Jumaat')
@push('document-output')
    <link rel="stylesheet" href="/workspace/document-output.css?v={{ config('app.asset_revision') }}">
    <script src="/workspace/document-output.js?v={{ config('app.asset_revision') }}" defer></script>
@endpush
@section('content')
    @php
        $money = fn ($sen) => \App\Domain\Money::decimal((int) $sen, true);
        $date = fn ($day) => \Carbon\CarbonImmutable::parse($day)->format('d/m/Y');
        $period = $date($weeks[0]['from']).' – '.$date($weeks[array_key_last($weeks)]['to']);
        $weekPeriod = fn ($week) => $date($week['from']).' – '.$date($week['to']);
        $note = 'Minggu Isnin hingga Ahad, mengikut tarikh catatan dalam bulan yang dipilih.';
        $filename = 'Penyata-Kutipan-Jumaat-'.$month;
    @endphp
    <div class="book-heading no-print" lang="ms">
        <a class="btn alt" href="{{ route('transactions', ['month' => $month]) }}">Kembali ke Transaksi</a>
        <div class="book-actions">
            <button class="btn" type="button" data-statement-download="{{ $filename }}">Muat Turun PDF (A4)</button>
            <button class="btn alt" type="button" data-print>Cetak</button>
        </div>
    </div>
    <section class="panel no-print" lang="ms">
        <form method="get" action="{{ route('reports.friday-statement') }}" class="book-fields">
            <label>Bulan <input type="month" name="month" value="{{ $month }}" placeholder="YYYY-MM" pattern="[0-9]{4}-[0-9]{2}" required></label>
            <button class="btn" type="submit">Papar Penyata</button>
        </form>
    </section>
    <article class="panel book-invoice book-statement statement-document" lang="ms">
        <header class="book-heading statement-header"><div>
            <p class="sub">{{ $branding['company'] }}</p>
            <h1>Penyata Kutipan Jumaat</h1>
            <p class="sub">{{ $period }}</p>
        </div></header>
        <div class="book-table" tabindex="0" role="region" aria-label="Kutipan Jumaat mengikut minggu">
            <table>
                <thead><tr><th scope="col">Minggu</th><th scope="col">Tempoh</th><th scope="col" class="statement-amount">Kutipan (RM)</th></tr></thead>
                <tbody>
                    @foreach ($weeks as $week)
                        <tr><th scope="row">Minggu {{ $loop->iteration }}</th>
                            <td>{{ $weekPeriod($week) }}</td><td class="statement-amount">{{ $money($week['amount']) }}</td></tr>
                    @endforeach
                    <tr class="book-total"><th scope="row" colspan="2">Jumlah Bulanan</th><td class="statement-amount">{{ $money($total) }}</td></tr>
                </tbody>
            </table>
        </div>
        <p class="sub">{{ $note }}</p>
    </article>
    @include('statement-pdf-data', ['statementData' => [
        'title' => 'Penyata Kutipan Jumaat',
        'scope' => 'friday',
        'period' => $period,
        'entries' => array_map(
            fn ($week, $index) => ['Minggu '.($index + 1), $weekPeriod($week), $money($week['amount'])],
            $weeks,
            array_keys($weeks),
        ),
        'totalReceived' => $money($total),
        'note' => $note,
    ]])
@endsection
