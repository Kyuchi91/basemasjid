@extends('layout')
@section('title', 'Transaksi')
@section('content')
    @php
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
                <thead><tr><th scope="col">Tarikh</th><th scope="col">Butiran</th><th scope="col">Akaun / Kaedah</th><th scope="col" class="statement-amount">Masuk (RM)</th><th scope="col" class="statement-amount">Keluar (RM)</th></tr></thead>
                <tbody>
                    @forelse ($entries as $entry)
                        <tr>
                            <td>{{ \Carbon\CarbonImmutable::parse($entry->posted_on)->format('d/m/Y') }}</td>
                            <td>{{ $entry->memo }}</td>
                            <td>{{ $entry->account_code === \App\Domain\Books::CASH ? 'Tunai' : $entry->account_name }}
                                <br><small>{{ \App\Domain\Books::activityMethod($entry) }}</small></td>
                            <td class="statement-amount">{{ $amount($entry->received) }}</td><td class="statement-amount">{{ $amount($entry->paid) }}</td>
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
