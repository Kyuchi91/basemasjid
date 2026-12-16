@extends('layout')
@section('title', $title)
@push('document-output')
    <link rel="stylesheet" href="/workspace/document-output.css?v={{ config('app.asset_revision') }}">
    <script src="/workspace/document-output.js?v={{ config('app.asset_revision') }}" defer></script>
@endpush
@section('content')
    @php
        $money = fn ($sen) => \App\Domain\Money::decimal((int) $sen, true);
        $date = fn ($day) => \Carbon\CarbonImmutable::parse($day)->format('d/m/Y');
        $combined = $scope === null;
    @endphp
    <div class="book-heading no-print" lang="ms">
        <a class="btn alt" href="{{ route('transactions', ['month' => $month]) }}">Kembali ke Transaksi</a>
        <div class="book-actions">
            <button class="btn" type="button" data-statement-download="{{ $filename }}">Muat Turun PDF (A4)</button>
            <button class="btn alt" type="button" data-print>Cetak</button>
        </div>
    </div>
    <section class="panel no-print" lang="ms">
        <form method="get" action="{{ route($statementRoute) }}" class="book-fields">
            <label>Bulan <input type="month" name="month" value="{{ $month }}" placeholder="YYYY-MM" pattern="[0-9]{4}-[0-9]{2}" required></label>
            <button class="btn" type="submit">Papar Penyata</button>
        </form>
    </section>
    <article class="panel book-invoice book-statement statement-document" aria-label="{{ $title }}" lang="ms">
        <header class="book-heading statement-header"><div>
            <p class="sub">{{ $branding['company'] }}</p>
            <h1>{{ $title }}</h1>
            <p class="sub">{{ $date($from) }} – {{ $date($to) }}</p>
        </div></header>
        <div class="book-table" tabindex="0" role="region" aria-label="Jadual transaksi">
            <table>
                <thead>
                    <tr><th scope="col">Tarikh</th><th scope="col">Butiran / Kategori</th><th scope="col">Akaun / Kaedah</th>
                        @if ($scope !== 'expense')<th scope="col" class="statement-amount">Masuk (RM)</th>@endif
                        @if ($scope !== 'income')<th scope="col" class="statement-amount">Keluar (RM)</th>@endif
                        @if ($combined)<th scope="col" class="statement-amount">Baki (RM)</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @if ($combined)
                        <tr class="book-total"><td>{{ $date($from) }}</td><th scope="row" colspan="4">Baki Awal</th><td class="statement-amount">{{ $money($opening) }}</td></tr>
                    @endif
                    @forelse ($entries as $entry)
                        <tr>
                            <td>{{ $date($entry->posted_on) }}</td>
                            <td>{{ $entry->memo }}
                                @if ($entry->party)<br><small>{{ $entry->party }}</small>@endif
                                @if ($entry->categories)<br><small class="sub">{{ $entry->categories }}</small>@endif
                            </td>
                            <td>
                                @foreach ($entry->accounts as $account)
                                    <div>{{ $account->account_code === \App\Domain\Books::CASH ? 'Tunai' : $account->account_name }}
                                        @if ($entry->accounts->count() > 1)
                                            <small>({{ $account->received ? '+'.$money($account->received) : '−'.$money($account->paid) }})</small>
                                        @endif
                                    </div>
                                @endforeach
                                @if ($entry->method !== '—')<small class="sub">{{ $entry->method }}</small>@endif
                            </td>
                            @if ($scope !== 'expense')<td class="statement-amount">{{ $entry->received ? $money($entry->received) : '—' }}</td>@endif
                            @if ($scope !== 'income')<td class="statement-amount">{{ $entry->paid ? $money($entry->paid) : '—' }}</td>@endif
                            @if ($combined)<td class="statement-amount">{{ $money($entry->balance) }}</td>@endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $combined ? 6 : 4 }}">Tiada transaksi untuk bulan ini.</td></tr>
                    @endforelse
                    <tr class="book-total"><td>{{ $date($to) }}</td><th scope="row" colspan="2">{{ $combined ? 'Baki Akhir' : ($scope === 'income' ? 'Jumlah Pendapatan' : 'Jumlah Perbelanjaan') }}</th>
                        @if ($scope !== 'expense')<td class="statement-amount">{{ $money($entries->sum('received')) }}</td>@endif
                        @if ($scope !== 'income')<td class="statement-amount">{{ $money($entries->sum('paid')) }}</td>@endif
                        @if ($combined)<td class="statement-amount">{{ $money($closing) }}</td>@endif
                    </tr>
                </tbody>
            </table>
        </div>
        @if ($combined)
            <p class="sub">Baki merangkumi semua akaun tunai dan bank. Pindahan dalaman ditunjukkan pada akaun yang terlibat.</p>
        @else
            <p class="sub">Merangkumi semua akaun tunai dan bank bagi bulan yang dipilih. Pindahan dalaman dikecualikan.</p>
        @endif
    </article>
    @include('monthly-statement-pdf-data')
@endsection
