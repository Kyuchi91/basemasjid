@extends('layout')
@section('title', \App\Domain\Books::invoiceNumber($invoice->id))
@push('document-output')
    <link rel="stylesheet" href="/workspace/document-output.css?v={{ config('app.asset_revision') }}">
    <script src="/workspace/document-output.js?v={{ config('app.asset_revision') }}" defer></script>
@endpush
@section('content')
    @php
        $filename = \App\Domain\Books::invoiceNumber($invoice->id).'-'.$invoice->issued_on;
    @endphp
    <div class="book-heading no-print">
        <a href="{{ route('invoices') }}">← Invoices</a>
        <div>
            <button class="btn" type="button" data-document-download="{{ $filename }}">Download PDF (A4)</button>
            <button class="btn alt" type="button" data-document-print="{{ $filename }}">Print (A4)</button>
        </div>
    </div>
    @php
        $workspace = json_decode($branding['workspace'] ?? '{}', true);
        $companyPhone = $workspace['co']['phone'] ?? '';
        $paymentQr = $workspace['payment_qr'] ?? null;
    @endphp
    <article class="panel book-invoice">
        <div class="book-heading">
            <div><strong>{{ $branding['company'] }}</strong>
                @if ($companyPhone)<div>Phone: {{ $companyPhone }}</div>@endif
                <h1>Invoice</h1></div>
            <div><strong>{{ \App\Domain\Books::invoiceNumber($invoice->id) }}</strong>
                <span class="chip {{ $invoice->paid_on ? '' : 'warn' }}">{{ $invoice->paid_on ? 'Paid' : 'Unpaid' }}</span></div>
        </div>
        <dl class="book-invoice-meta">
            <div><dt>Bill to</dt><dd>{{ $invoice->party }}@if ($customerPhone)<br>Phone: {{ $customerPhone }}@endif</dd></div>
            <div><dt>Issued</dt><dd>{{ $invoice->issued_on }}</dd></div>
            <div><dt>Due</dt><dd>{{ $invoice->due_on ?? '—' }}</dd></div>
        </dl>
        <div class="book-table">
            <table>
                <thead><tr><th>Product</th><th>Qty</th><th>Unit price (MYR)</th><th>Total (MYR)</th></tr></thead>
                <tbody>@foreach ($items as $item)
                    <tr><td><strong>{{ $item->product_name ?? $item->description }}</strong>
                        @if ($item->product_name && $item->description !== '')<br><small>{{ $item->description }}</small>@endif
                        </td><td>{{ $item->quantity }}</td>
                        <td>{{ \App\Domain\Money::decimal($item->unit_price, true) }}</td>
                        <td>{{ \App\Domain\Money::decimal($item->quantity * $item->unit_price, true) }}</td></tr>
                @endforeach</tbody>
            </table>
        </div>
        @if ($invoice->discount_amount)
            <p class="book-invoice-total">Discount RM {{ \App\Domain\Money::decimal($invoice->discount_amount, true) }}</p>
        @endif
        @if ($invoice->tax_amount)
            <p class="book-invoice-total">SST RM {{ \App\Domain\Money::decimal($invoice->tax_amount, true) }}</p>
        @endif
        <p class="book-invoice-total"><strong>Total</strong> RM {{ \App\Domain\Money::decimal($invoice->amount, true) }}</p>
        @if ($paymentQr)
            <div style="width:fit-content;margin:12px 0 0 auto;text-align:center;break-inside:avoid">
                <strong>{{ $invoice->paid_on ? 'Payment QR code' : 'Scan to pay' }}</strong>
                <img src="{{ $paymentQr }}" alt="Payment QR code" width="164" height="164" style="display:block;object-fit:contain;background:#fff;padding:10px">
            </div>
        @endif
        @if ($branding['footer'])<p class="book-footer">{{ $branding['footer'] }}</p>@endif
    </article>
    <section class="panel no-print">
        <h2>Payment</h2>
        @if ($invoice->paid_on)
            <p>Paid on {{ $invoice->paid_on }} via {{ \App\Domain\Books::PAYMENT_METHODS[$invoice->payment_method] ?? $cashAccounts[$invoice->paid_account] }}.</p>
            @if ($receipt)<a class="btn alt" href="{{ route('receipts.show', $receipt) }}">Customer receipt {{ \App\Domain\Books::receiptNumber($receipt) }}</a>@endif
        @else
            @include('payment', ['document' => $invoice])
        @endif
    </section>
@endsection
