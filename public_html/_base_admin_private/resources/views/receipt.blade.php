@extends('layout')
@section('title', \App\Domain\Books::receiptNumber($receipt->id))
@push('document-output')
    <link rel="stylesheet" href="/workspace/document-output.css?v={{ config('app.asset_revision') }}">
    <script src="/workspace/document-output.js?v={{ config('app.asset_revision') }}" defer></script>
@endpush
@section('content')
    @php
        $number = \App\Domain\Books::receiptNumber($receipt->id);
        $workspace = json_decode($branding['workspace'] ?? '{}', true);
        $companyDetails = $workspace['co'] ?? [];
        $logo = ($workspace['logo'] ?? null) ?: asset('art/mosque.png');
    @endphp
    <div class="book-heading no-print">
        <a href="{{ route('home') }}#income">← Pendapatan</a>
        <div class="receipt-actions">
            <button class="btn" type="button" data-receipt-download="{{ $number }}">Muat turun PNG</button>
            <button class="btn alt" type="button" data-receipt-print="{{ $number }}" data-print-logo="{{ $workspace['receipt_print_logo'] ?? '' }}" data-paper-width="{{ ($workspace['receipt_paper_width'] ?? '80') === '58' ? '58' : '80' }}">Cetak resit</button>
        </div>
    </div>
    <article class="book-invoice thermal-receipt" lang="ms">
        <header class="receipt-heading">
            <img class="receipt-logo" src="{{ $logo }}" alt="">
            <h2>{{ $branding['company'] }}</h2>
            @if (!empty($companyDetails['addr']))<p>{{ $companyDetails['addr'] }}</p>@endif
            <p>Resit Terimaan</p><strong>{{ $number }}</strong>
        </header>
        <dl>
            <div><dt>Diterima daripada</dt><dd>{{ $receipt->party }}</dd></div>
            <div><dt>Tarikh bayaran</dt><dd>{{ $receipt->received_on }}</dd></div>
            <div><dt>Kaedah bayaran</dt><dd>{{ ['cash' => 'Tunai', 'bank' => 'Bank', 'qr' => 'Kod QR'][$receipt->method] ?? $receipt->method }}</dd></div>
            @if ($receipt->reference)<div><dt>Rujukan bayaran</dt><dd>{{ $receipt->reference }}</dd></div>@endif
        </dl>
        @if ($receipt->kind === 'receipt')
            <dl><div><dt>Butiran</dt><dd>{{ $items->first()?->description }}</dd></div></dl>
        @elseif ($items->isNotEmpty())
            <div class="receipt-lines">
                @foreach ($items as $item)
                    <div class="receipt-item">
                        <strong>{{ $item->product_name ?? $item->description }}</strong>
                        @if ($item->product_name && $item->description !== '')<p>{{ $item->description }}</p>@endif
                        <div class="receipt-line-total">
                            <span>{{ $item->quantity }} × {{ \App\Domain\Money::decimal($item->unit_price, true) }}</span>
                            <span>{{ \App\Domain\Money::decimal($item->unit_price * $item->quantity, true) }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
        <div class="receipt-totals">
            @if ($receipt->discount_amount)<div class="receipt-line-total"><span>Discount</span><span>{{ \App\Domain\Money::decimal($receipt->discount_amount, true) }}</span></div>@endif
            @if ($receipt->tax_amount)<div class="receipt-line-total"><span>SST</span><span>{{ \App\Domain\Money::decimal($receipt->tax_amount, true) }}</span></div>@endif
            <div class="receipt-line-total receipt-grand-total"><span>Jumlah diterima</span><span>{{ \App\Domain\Money::decimal($receipt->amount, true) }}</span></div>
        </div>
    </article>
@endsection
