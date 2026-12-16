@extends('pos.layout')
@section('title', 'Jualan Segera')
@push('document-output')
<link rel="stylesheet" href="/workspace/document-output.css?v={{ config('app.asset_revision') }}">
<script src="/workspace/document-output.js?v={{ config('app.asset_revision') }}" defer></script>
@endpush
@push('scripts')
<script src="/workspace/stall-pos.js?v={{ config('app.asset_revision') }}" defer></script>
@endpush
@section('content')
<main id="stall-pos" data-sale-url="{{ route('pos.sale') }}" data-products-url="{{ route('pos.products') }}"
    data-login-url="{{ route('pos.login') }}" data-cashier-id="{{ auth()->id() }}">
  <script type="application/json" id="pos-catalog">@json($products)</script>
  <header class="intro">
    <p>{{ $cashier }}</p><h1>Jualan Segera</h1>
  </header>
  <p id="pos-notice" class="pos-alert" role="status" hidden></p>
  <div class="layout">
    <section class="catalog" aria-label="Produk">
      <label class="search"><span aria-hidden="true"></span><input type="search" id="search" placeholder="Cari produk…" aria-label="Cari produk"></label>
      <div id="products" class="products"></div>
      <p id="no-products" class="empty" hidden></p>
    </section>
    <aside class="cart panel" id="cart" aria-labelledby="cart-title">
      <header class="panelhead"><div><h2 id="cart-title" tabindex="-1">Pesanan semasa</h2><small id="cart-count"></small></div><button class="icon mobileclose" type="button" id="close-cart" aria-label="Tutup pesanan">×</button></header>
      <div id="items" class="rows"></div>
      <div class="panel-foot">
        <div class="total">Jumlah <strong id="total">RM0.00</strong></div>
        <button class="action" type="button" id="checkout">Bayar</button>
      </div>
    </aside>
  </div>
</main>
<footer class="mobilebar">
  <div class="mobile-summary"><small id="mobile-count">0 item</small><strong id="mobile-total">RM0.00</strong></div>
  <button class="action" type="button" id="review" aria-controls="cart" aria-expanded="false">
    <span class="tablet-review-label">Lihat pesanan</span><span id="phone-review" class="phone-review-label">Pesanan · 0</span>
  </button>
  <button class="action phone-pay" type="button" id="phone-pay"><span id="phone-pay-label">Bayar</span> <strong id="phone-total">RM0.00</strong></button>
</footer>
<p id="status" class="sr" role="status"></p>
<dialog id="item-price" aria-labelledby="item-price-title">
  <header class="panelhead"><h2 id="item-price-title">Tetapkan harga</h2><form method="dialog"><button class="icon" aria-label="Tutup">×</button></form></header>
  <form id="item-price-form" class="modal-body">
    <p id="item-price-product"></p>
    <label class="amount-label">Harga seunit (RM)<input id="item-price-value" type="number" inputmode="decimal" min="0.01" max="99999999.99" step="0.01" required autofocus></label>
    <button type="submit" class="action">Simpan harga</button>
  </form>
</dialog>
<dialog id="payment" aria-labelledby="payment-title">
  <header class="panelhead"><h2 id="payment-title">Bayaran</h2><form method="dialog"><button class="icon" aria-label="Tutup bayaran">×</button></form></header>
  <div class="modal-body">
    <div class="total">Jumlah perlu dibayar <strong id="payment-total"></strong></div>
    <div class="methods" aria-label="Kaedah bayaran">
      <button type="button" class="action secondary" data-method="cash" aria-pressed="true">Tunai</button>
      <button type="button" class="action secondary" data-method="qr" aria-pressed="false">QR</button>
    </div>
    <div id="cash-fields">
      <label class="amount-label">Tunai diterima (RM)<input type="number" id="cash" min="0" step=".01" inputmode="decimal" placeholder="0.00"></label>
      <div class="row"><button type="button" class="small-action" id="exact">Jumlah tepat</button><span>Baki <strong id="change">RM0.00</strong></span></div>
    </div>
    <div id="qr-flow" class="muted" hidden>
        @if ($paymentQr)
            <img class="payment-qr-demo" src="{{ $paymentQr }}" alt="Kod QR bayaran kedai">
        @endif
        <p>Semak bayaran dalam aplikasi bank sebelum mengesahkan jualan.</p>
    </div>
    @if ($queueEnabled)
        <label class="queue-choice"><input type="checkbox" id="use-queue"> Tambah nombor giliran</label>
    @endif
    <p id="payment-notice" class="pos-alert" role="status" hidden></p>
    <button class="action" type="button" id="complete">Sahkan bayaran</button>
  </div>
</dialog>
<dialog id="done" aria-labelledby="done-title">
  <header class="panelhead"><h2 id="done-title">Bayaran direkodkan</h2><form method="dialog"><button class="icon" aria-label="Tutup resit">×</button></form></header>
  <div class="modal-body">
    <p id="receipt-number"></p>
    <button class="btn action secondary" type="button" id="print-receipt">Cetak resit</button>
    <p id="receipt-print-notice" class="pos-alert" role="status" hidden></p>
    <a class="action secondary" id="receipt-link">Lihat resit</a>
    <button type="button" id="new-order" class="action">Jualan baharu</button>
  </div>
</dialog>
@endsection
