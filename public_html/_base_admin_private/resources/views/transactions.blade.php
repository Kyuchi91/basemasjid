@extends('layout')
@section('title', 'Transaksi')
@section('content')
    @php
        $accounts = [\App\Domain\Books::CASH => 'Tunai', \App\Domain\Books::BANK => 'Bank'];
        $amount = fn ($sen) => $sen ? \App\Domain\Money::decimal((int) $sen, true) : '—';
    @endphp
    <div class="book-heading" lang="ms">
        <h1>Transaksi</h1>
        <div class="book-actions">
            <a class="btn alt" href="{{ route('home') }}">Menu utama</a>
            <a class="btn" href="{{ route('reports.monthly-statement', ['month' => $month]) }}">Penyata Bulanan (PDF)</a>
            <a class="btn alt" href="{{ route('reports.friday-statement', ['month' => $month]) }}">Penyata Kutipan Jumaat</a>
        </div>
    </div>
    <section class="panel" lang="ms">
        <form class="book-fields" method="get" action="{{ route('transactions') }}">
            <label>Bulan <input type="month" name="month" value="{{ $month }}" placeholder="YYYY-MM" pattern="[0-9]{4}-[0-9]{2}" required></label>
            <button class="btn alt" type="submit">Papar Transaksi</button>
        </form>
        <div class="book-table book-statement" tabindex="0" role="region" aria-label="Jadual transaksi tunai dan bank">
            <table>
                <thead><tr><th scope="col">Tarikh</th><th scope="col">Butiran</th><th scope="col">Akaun</th><th scope="col">Masuk (RM)</th><th scope="col">Keluar (RM)</th></tr></thead>
                <tbody>
                    @forelse ($entries as $entry)
                        <tr>
                            <td>{{ \Carbon\CarbonImmutable::parse($entry->posted_on)->format('d/m/Y') }}</td>
                            <td>{{ $entry->memo }}</td><td>{{ $accounts[$entry->account_code] }}</td>
                            <td>{{ $amount($entry->received) }}</td><td>{{ $amount($entry->paid) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Tiada transaksi untuk bulan ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('page-links', ['records' => $entries])
    </section>
@endsection
