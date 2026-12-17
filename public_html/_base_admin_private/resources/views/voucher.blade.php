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
        $cash = $voucher->paid_account === \App\Domain\Books::CASH;
        $method = \App\Domain\Books::PAYMENT_LABELS[$voucher->payment_method] ?? ($cash ? 'Tunai' : 'Pindahan bank');
        $reference = $voucher->payment_reference ?: $voucher->reference;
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
            <div class="voucher-number"><h1>Baucar Bayaran</h1><p>{{ $number }}</p></div>
        </header>
        <dl class="book-invoice-meta voucher-payment">
            <div class="voucher-payee"><dt>Dibayar kepada</dt><dd>{{ $voucher->party }}</dd></div>
            <div><dt>Tarikh bayaran</dt><dd>{{ \Carbon\CarbonImmutable::parse($voucher->paid_on)->format('d/m/Y') }}</dd></div>
            <div><dt>Kaedah bayaran</dt><dd>{{ $method }}</dd></div>
            @if (!$cash && $voucher->bank_name)
                <div><dt>Akaun bank</dt><dd>{{ $voucher->bank_name }}</dd></div>
            @endif
            @if ($reference)
                <div><dt>{{ $voucher->payment_method === 'cheque' ? 'No. cek' : 'No. rujukan' }}</dt><dd>{{ $reference }}</dd></div>
            @endif
            @if ($voucher->category_name)
                <div><dt>Kategori perbelanjaan</dt><dd>{{ $voucher->category_name }}</dd></div>
            @endif
        </dl>
        <div class="book-table"><table>
            <thead><tr><th scope="col">Butiran bayaran</th></tr></thead>
            <tbody>@foreach ($details as $detail)<tr><td>{{ $detail }}</td></tr>@endforeach</tbody>
        </table></div>
        <p class="book-invoice-total"><strong>Jumlah dibayar</strong> RM {{ \App\Domain\Money::decimal($voucher->amount, true) }}</p>
        <div class="voucher-signatures">
            <span>Disediakan oleh</span><span>Diluluskan oleh</span><span>Tandatangan penerima</span>
        </div>
    </article>
@endsection
