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
        $method = \App\Domain\Books::PAYMENT_LABELS[$receipt->method] ?? $receipt->method;
        $accountLabel = $receipt->paid_account === \App\Domain\Books::CASH ? 'Tunai' : ($cashAccounts[$receipt->paid_account] ?? null);
        $money = fn ($sen) => \App\Domain\Money::decimal((int) $sen, true);
    @endphp
    <div class="book-heading no-print">
        <a href="{{ route('home') }}#income">← Pendapatan</a>
        <div class="receipt-actions">
            <button class="btn" type="button" data-document-print="{{ $number }}" data-output-source="receipt-landscape">Cetak melintang (A4)</button>
            <button class="btn alt" type="button" data-document-download="{{ $number }}" data-output-source="receipt-landscape">PDF melintang (A4)</button>
            <button class="btn alt" type="button" data-receipt-print="{{ $number }}" data-output-source="receipt-roll" data-print-logo="{{ $workspace['receipt_print_logo'] ?? '' }}" data-paper-width="{{ ($workspace['receipt_paper_width'] ?? '80') === '58' ? '58' : '80' }}">Cetak resit gulung</button>
            <button class="btn alt" type="button" data-receipt-download="{{ $number }}" data-output-source="receipt-roll">Muat turun PNG</button>
        </div>
    </div>
    <article class="book-invoice receipt-landscape" id="receipt-landscape" lang="ms">
        <div class="receipt-bismillah">Bismillahirrahmanirrahim</div>
        <header class="receipt-wide-header">
            <div class="receipt-wide-brand"><img src="{{ $logo }}" alt="" width="64" height="64">
                <div><h2>{{ $branding['company'] }}</h2>
                    @if (!empty($companyDetails['addr']))<p class="receipt-detail-text">{{ $companyDetails['addr'] }}</p>@endif
                    @if (!empty($companyDetails['phone']))<p>{{ $companyDetails['phone'] }}</p>@endif
                </div>
            </div>
            <div><strong>Resit Terimaan</strong><div>{{ $number }}</div></div>
        </header>
        <div class="receipt-wide-body">
            <dl class="receipt-wide-meta">
                <div><dt>Diterima daripada</dt><dd>{{ $receipt->party }}</dd></div>
                <div><dt>Tarikh bayaran</dt><dd>{{ \Carbon\CarbonImmutable::parse($receipt->received_on)->format('d/m/Y') }}</dd></div>
                <div><dt>Kaedah bayaran</dt><dd>{{ $method }}</dd></div>
                @if ($accountLabel)<div><dt>Akaun</dt><dd>{{ $accountLabel }}</dd></div>@endif
                @if ($receipt->reference)<div><dt>Rujukan bayaran</dt><dd>{{ $receipt->reference }}</dd></div>@endif
            </dl>
            <section class="receipt-wide-details">
                <h3>Butiran Terimaan</h3>
                @if ($receipt->kind === 'receipt')
                    <p>{{ $items->first()?->description }}</p>
                @elseif ($items->isNotEmpty())
                    <ul>
                        @foreach ($items as $item)
                            <li>{{ $item->product_name ?? $item->description }}
                                @if ($item->product_name && $item->description !== '')<br>{{ $item->description }}@endif
                                · {{ $item->quantity }} × RM {{ $money($item->unit_price) }}
                            </li>
                        @endforeach
                    </ul>
                @endif
                @if ($receipt->notes)<p class="receipt-detail-text">{{ $receipt->notes }}</p>@endif
                @if ($receipt->discount_amount)<p>Diskaun RM {{ $money($receipt->discount_amount) }}</p>@endif
                @if ($receipt->tax_amount)<p>SST RM {{ $money($receipt->tax_amount) }}</p>@endif
                <p class="receipt-wide-total"><span>Jumlah diterima</span><strong>RM {{ $money($receipt->amount) }}</strong></p>
            </section>
        </div>
        <footer class="receipt-wide-footer">Jazakumullahu khairan. Semoga Allah menerima sedekah dan amal kebaikan kita.</footer>
    </article>
    <article class="book-invoice thermal-receipt" id="receipt-roll" lang="ms" hidden>
        <header class="receipt-heading">
            <img class="receipt-logo" src="{{ $logo }}" alt="">
            <h2>{{ $branding['company'] }}</h2>
            @if (!empty($companyDetails['addr']))<p>{{ $companyDetails['addr'] }}</p>@endif
            <p>Resit Terimaan</p><strong>{{ $number }}</strong>
        </header>
        <dl>
            <div><dt>Diterima daripada</dt><dd>{{ $receipt->party }}</dd></div>
            <div><dt>Tarikh bayaran</dt><dd>{{ $receipt->received_on }}</dd></div>
            <div><dt>Kaedah bayaran</dt><dd>{{ $method }}</dd></div>
            @if ($accountLabel && $receipt->paid_account !== \App\Domain\Books::CASH)<div><dt>Akaun</dt><dd>{{ $accountLabel }}</dd></div>@endif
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
        @if ($receipt->notes)<p class="receipt-detail-text">{{ $receipt->notes }}</p>@endif
        <div class="receipt-totals">
            @if ($receipt->discount_amount)<div class="receipt-line-total"><span>Discount</span><span>{{ \App\Domain\Money::decimal($receipt->discount_amount, true) }}</span></div>@endif
            @if ($receipt->tax_amount)<div class="receipt-line-total"><span>SST</span><span>{{ \App\Domain\Money::decimal($receipt->tax_amount, true) }}</span></div>@endif
            <div class="receipt-line-total receipt-grand-total"><span>Jumlah diterima</span><span>{{ \App\Domain\Money::decimal($receipt->amount, true) }}</span></div>
        </div>
        <p class="receipt-roll-footer">Jazakumullahu khairan. Semoga Allah menerima sedekah kita.</p>
    </article>
@endsection
