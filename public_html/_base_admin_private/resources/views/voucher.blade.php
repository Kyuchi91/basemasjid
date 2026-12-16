@extends('layout')
@section('title', \App\Domain\Books::voucherNumber($voucher->id))
@push('document-output')
    <link rel="stylesheet" href="/workspace/document-output.css?v={{ config('app.asset_revision') }}">
    <script src="/workspace/document-output.js?v={{ config('app.asset_revision') }}" defer></script>
@endpush
@section('content')
    @php
        $number = \App\Domain\Books::voucherNumber($voucher->id);
        $workspace = json_decode($branding['workspace'] ?? '{}', true);
        $masjid = $workspace['co'] ?? [];
        $logo = ($workspace['logo'] ?? null) ?: asset('art/mosque.png');
    @endphp
    <div class="book-heading no-print" lang="ms">
        <a href="{{ route('home') }}#expenses">← Perbelanjaan</a>
        <div class="book-actions">
            <button class="btn" type="button" data-document-download="{{ $number }}">Muat turun PDF (A4)</button>
            <button class="btn alt" type="button" data-document-print="{{ $number }}">Cetak (A4)</button>
        </div>
    </div>
    <article class="panel book-invoice payment-voucher" lang="ms">
        <header class="book-heading voucher-header">
            <div class="voucher-brand">
                <img src="{{ $logo }}" alt="" width="64" height="64">
                <div><strong>{{ $branding['company'] }}</strong>
                    @if (!empty($masjid['addr']))<p class="book-footer">{{ $masjid['addr'] }}</p>@endif
                    @if (!empty($masjid['phone']))<p>{{ $masjid['phone'] }}</p>@endif
                    @if (!empty($masjid['reg']))<p>No. pendaftaran: {{ $masjid['reg'] }}</p>@endif
                </div>
            </div>
            <div><h1>Baucar Bayaran</h1><p>{{ $number }}</p></div>
        </header>
        <dl class="book-invoice-meta">
            <div><dt>Dibayar kepada</dt><dd>{{ $voucher->party }}</dd></div>
            <div><dt>Tarikh bayaran</dt><dd>{{ $voucher->paid_on }}</dd></div>
            <div><dt>Kaedah</dt><dd>Tunai</dd></div>
            @if ($voucher->payment_reference || $voucher->reference)
                <div><dt>Rujukan</dt><dd>{{ $voucher->payment_reference ?: $voucher->reference }}</dd></div>
            @endif
        </dl>
        <div class="book-table"><table>
            <thead><tr><th scope="col">Butiran bayaran</th></tr></thead>
            <tbody>@foreach ($details as $detail)<tr><td>{{ $detail }}</td></tr>@endforeach</tbody>
        </table></div>
        <p class="book-invoice-total"><strong>Jumlah dibayar</strong> RM {{ \App\Domain\Money::decimal($voucher->amount, true) }}</p>
        <div class="voucher-signatures"><span>Disediakan oleh</span><span>Tandatangan penerima</span></div>
    </article>
@endsection
