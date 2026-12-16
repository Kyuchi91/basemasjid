@extends('layout')
@section('title', 'Penyata Bulanan')
@push('document-output')
    <link rel="stylesheet" href="/workspace/document-output.css?v={{ config('app.asset_revision') }}">
    <script src="/workspace/document-output.js?v={{ config('app.asset_revision') }}" defer></script>
@endpush
@section('content')
    @php
        $money = fn ($sen) => \App\Domain\Money::decimal((int) $sen, true);
        $date = fn ($day) => \Carbon\CarbonImmutable::parse($day)->format('d/m/Y');
        $filename = 'Penyata-Bulanan-'.$month;
        $workspace = json_decode($branding['workspace'] ?? '{}', true) ?? [];
        $details = $workspace['co'] ?? [];
        $logo = ($workspace['logo'] ?? null) ?: asset('art/mosque.png');
        $signers = json_decode($branding['statement_signatories'] ?? '{}', true) ?? [];
    @endphp
    <div class="book-heading no-print" lang="ms">
        <a class="btn alt" href="{{ route('transactions', ['month' => $month]) }}">Kembali ke Transaksi</a>
        <div class="book-actions">
            <button class="btn" type="button" data-document-download="{{ $filename }}">Muat Turun PDF (A4)</button>
            <button class="btn alt" type="button" data-document-print="{{ $filename }}">Cetak</button>
            <a class="btn alt" href="{{ route('settings.statement-signatures') }}">Tandatangan Penyata</a>
        </div>
    </div>
    <section class="panel no-print" lang="ms">
        <form method="get" action="{{ route('reports.monthly-statement') }}" class="book-fields">
            <label>Bulan <input type="month" name="month" value="{{ $month }}" placeholder="YYYY-MM" pattern="[0-9]{4}-[0-9]{2}" required></label>
            <button class="btn" type="submit">Papar Penyata</button>
        </form>
    </section>
    <article class="book-invoice book-statement statement-document official-statement" aria-label="Penyata Bulanan" lang="ms">
        <header class="official-statement-header">
            <div class="statement-mosque">
                <img class="statement-logo" src="{{ $logo }}" alt="" width="64" height="64">
                <div>
                    <strong>{{ $branding['company'] }}</strong>
                    @if (!empty($details['reg']))<p>No. pendaftaran {{ $details['reg'] }}</p>@endif
                    @if (!empty($details['addr']))<p class="statement-address">{{ $details['addr'] }}</p>@endif
                    @if (!empty($details['phone']))<p>Tel. {{ $details['phone'] }}</p>@endif
                    @if (!empty($details['email']))<p>{{ $details['email'] }}</p>@endif
                    @if (!empty($details['web']))<p>{{ $details['web'] }}</p>@endif
                </div>
            </div>
            <div class="statement-title">
                <h1>Penyata Bulanan</h1>
                <p>Aliran Tunai Masjid</p>
                <dl><div><dt>Tempoh Penyata</dt><dd>{{ $date($from) }} – {{ $date($to) }}</dd></div></dl>
            </div>
        </header>
        <div class="book-table" tabindex="0" role="region" aria-label="Jadual transaksi">
            <table>
                <thead>
                    <tr><th scope="col">Tarikh</th><th scope="col">Butiran / Kategori</th><th scope="col">Akaun / Kaedah</th>
                        <th scope="col" class="statement-amount">Masuk (RM)</th><th scope="col" class="statement-amount">Keluar (RM)</th><th scope="col" class="statement-amount">Baki (RM)</th></tr>
                </thead>
                <tbody>
                    <tr class="book-total statement-opening"><td>{{ $date($from) }}</td><th scope="row" colspan="4">Baki Awal</th><td class="statement-amount">{{ $money($opening) }}</td></tr>
                    @forelse ($entries as $entry)
                        <tr>
                            <td>{{ $date($entry->posted_on) }}</td>
                            <td>{{ $entry->memo }}
                                @if ($entry->party)<br><small>{{ $entry->party }}</small>@endif
                                @if ($entry->categories)<br><small class="sub">{{ $entry->categories }}</small>@endif
                                @if ($entry->payment_reference)<br><small>Ruj. {{ $entry->payment_reference }}</small>@endif
                            </td>
                            <td>
                                @foreach ($entry->accounts as $account)
                                    <div>{{ $account->account_code === \App\Domain\Books::CASH ? 'Tunai' : $account->account_name }}
                                        @if ($entry->accounts->count() > 1)
                                            @if ($account->received)<small>+{{ $money($account->received) }}</small>@endif
                                            @if ($account->paid)<small>−{{ $money($account->paid) }}</small>@endif
                                        @endif
                                    </div>
                                @endforeach
                                @if ($entry->method !== '—')<small class="sub">{{ $entry->method }}</small>@endif
                            </td>
                            <td class="statement-amount">{{ $entry->received ? $money($entry->received) : '—' }}</td>
                            <td class="statement-amount">{{ $entry->paid ? $money($entry->paid) : '—' }}</td>
                            <td class="statement-amount">{{ $money($entry->balance) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6">Tiada transaksi untuk bulan ini.</td></tr>
                    @endforelse
                    <tr class="book-total statement-closing"><td>{{ $date($to) }}</td><th scope="row" colspan="2">Baki Akhir</th>
                        <td class="statement-amount">{{ $money($entries->sum('received')) }}</td>
                        <td class="statement-amount">{{ $money($entries->sum('paid')) }}</td><td class="statement-amount">{{ $money($closing) }}</td></tr>
                </tbody>
            </table>
        </div>
        <p class="statement-note">Baki merangkumi tunai dan semua akaun bank masjid. Pindahan dalaman dipaparkan pada akaun yang terlibat.</p>
        <footer class="statement-approval" aria-label="Pengesahan penyata">
            <section class="statement-signature">
                <h2>Disediakan oleh</h2>
                <div class="signature-line">Tandatangan</div>
                @if (!empty($signers['treasurer_name']))<strong>{{ $signers['treasurer_name'] }}</strong>@endif
                <p>{{ $signers['treasurer_position'] ?? 'Bendahari' }}</p>
                <p>{{ $branding['company'] }}</p>
            </section>
            <section class="statement-signature">
                <h2>Disahkan oleh</h2>
                <div class="signature-line">Tandatangan</div>
                @if (!empty($signers['chairperson_name']))<strong>{{ $signers['chairperson_name'] }}</strong>@endif
                <p>{{ $signers['chairperson_position'] ?? 'Pengerusi' }}</p>
                <p>{{ $branding['company'] }}</p>
            </section>
        </footer>
    </article>
@endsection
