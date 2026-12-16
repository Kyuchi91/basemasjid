@extends(($isStallReceipt ?? false) ? 'pos.layout' : 'layout')
@section('title', \App\Domain\Books::receiptNumber($receipt->id))
@push('document-output')
    <link rel="stylesheet" href="/workspace/document-output.css?v={{ config('app.asset_revision') }}">
    <script src="/workspace/document-output.js?v={{ config('app.asset_revision') }}" defer></script>
@endpush
@section('content')
    @php
        $number = \App\Domain\Books::receiptNumber($receipt->id);
        $source = $receipt->kind === 'sale' ? \App\Domain\Books::saleNumber($receipt->document_id) : \App\Domain\Books::invoiceNumber($receipt->document_id);
        $workspace = json_decode($branding['workspace'] ?? '{}', true);
        $companyDetails = $workspace['co'] ?? [];
        $logo = ($workspace['logo'] ?? null) ?: asset('art/castle.png');
    @endphp
    @if ($isStallReceipt ?? false)<main class="pos-receipt">@endif
    <div class="book-heading no-print">
        @if ($isStallReceipt ?? false)
            <a class="action secondary" href="{{ route('pos.home') }}">Jualan baharu</a>
        @else
            <a href="{{ route('home') }}#transactions-receipts">← Receipts</a>
        @endif
        <div class="receipt-actions">
            <button class="btn" type="button" data-receipt-download="{{ $number }}">Download PNG</button>
            <button class="btn alt" type="button" data-receipt-print="{{ $number }}" data-print-logo="{{ $workspace['receipt_print_logo'] ?? '' }}" data-paper-width="{{ ($workspace['receipt_paper_width'] ?? '80') === '58' ? '58' : '80' }}">{{ ($isStallReceipt ?? false) ? 'Cetak resit' : 'Print receipt' }}</button>
        </div>
    </div>
    <article class="book-invoice thermal-receipt">
        <header class="receipt-heading">
            <img class="receipt-logo" src="{{ $logo }}" alt="">
            <h2>{{ $branding['company'] }}</h2>
            @if (!empty($companyDetails['addr']))<p>{{ $companyDetails['addr'] }}</p>@endif
            <p>Customer receipt</p><strong>{{ $number }}</strong>
        </header>
        @if (isset($receipt->queue_number))
            <p class="receipt-queue">{{ (($isStallReceipt ?? false) || ($workspace['lang'] ?? 'ms') === 'ms') ? 'Nombor giliran' : 'Queue number' }} <strong>{{ $receipt->queue_number }}</strong></p>
        @endif
        <dl>
            <div><dt>{{ $receipt->kind === 'sale' ? 'Sale' : 'Invoice' }}</dt>
                <dd>@if ($receipt->kind === 'invoice')<a href="{{ route('invoices.show', $receipt->document_id) }}">{{ $source }}</a>@else{{ $source }}@endif</dd></div>
            <div><dt>Received from</dt><dd>{{ $receipt->party }}</dd></div>
            <div><dt>Payment date</dt><dd>{{ $receipt->received_on }}</dd></div>
            <div><dt>Payment method</dt><dd>{{ \App\Domain\Books::PAYMENT_METHODS[$receipt->method] }}</dd></div>
            @if ($receipt->reference)<div><dt>Payment reference</dt><dd>{{ $receipt->reference }}</dd></div>@endif
        </dl>
        @if ($items->isNotEmpty())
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
            <div class="receipt-line-total receipt-grand-total"><span>Amount received</span><span>{{ \App\Domain\Money::decimal($receipt->amount, true) }}</span></div>
        </div>
    </article>
    @if ($isStallReceipt ?? false)</main>@endif
@endsection
