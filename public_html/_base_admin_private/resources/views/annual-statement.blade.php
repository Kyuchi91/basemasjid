@extends('layout')
@section('title', $statementPdf['title'])

@push('document-output')
    <script src="/workspace/document-output.js?v={{ config('app.asset_revision') }}" defer></script>
@endpush

@section('content')
    <div class="book-heading no-print">
        @if ($transactionsMonth)
            @php($returnToTransactions = http_build_query(['month' => $transactionsMonth, 'page' => request()->integer('page', 1), 'tab' => 'yearly', 'year' => $year]))
            <a class="btn alt" href="{{ route('home') }}#transactions?{{ $returnToTransactions }}">Kembali ke Transaksi</a>
        @else
            <a class="btn alt" href="{{ route('home') }}#reports?year={{ $year }}">Kembali ke Laporan</a>
        @endif
        <button class="btn" type="button" data-statement-download="{{ $statementPdf['filename'] }}">Muat Turun Semua PDF (A4)</button>
    </div>
    <section class="panel annual-heading">
        <div>
            <p class="sub">{{ $branding['company'] }} · {{ $statementPdf['period'] }}</p>
            <h1>{{ $statementPdf['title'] }}</h1>
        </div>
        <form class="book-fields no-print" method="get" action="{{ route('reports.annual-statement') }}">
            @if ($transactionsMonth)
                <input type="hidden" name="from" value="transactions">
                <input type="hidden" name="month" value="{{ $transactionsMonth }}">
                <input type="hidden" name="page" value="{{ request()->integer('page', 1) }}">
            @endif
            <label>Tahun <input type="text" inputmode="numeric" name="year" pattern="[0-9]{4}" maxlength="4" value="{{ $year }}" required></label>
            <button class="btn alt" type="submit">Papar Penyata</button>
        </form>
    </section>

    @foreach ($statementPdf['tables'] as $table)
        <section class="panel annual-report" @if ($loop->first || $table['group'] !== 'summary') id="annual-{{ $table['group'] }}" @endif>
            <div class="book-heading">
                <h2>{{ $table['title'] }}</h2>
                @if ($loop->first || $table['group'] !== 'summary')
                    <button class="btn alt no-print" type="button" data-statement-download="{{ $statementPdf['filename'] }}"
                        data-annual-group="{{ $table['group'] }}">Muat Turun PDF</button>
                @endif
            </div>
            <div class="book-table annual-table" role="region" tabindex="0" aria-label="{{ $table['title'] }}">
                <table>
                    <thead><tr>
                        @foreach ($table['headers'] as $header)
                            <th scope="col">{{ $header }}</th>
                        @endforeach
                    </tr></thead>
                    <tbody>
                        @forelse ($table['rows'] as $row)
                            <tr>
                                <th scope="row">{{ $row[0] }}</th>
                                @foreach (array_slice($row, 1) as $value)
                                    <td>{{ $value }}</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td colspan="{{ count($table['headers']) }}">Tiada catatan dalam tahun ini.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot><tr class="book-total">
                        <th scope="row">{{ $table['total'][0] }}</th>
                        @foreach (array_slice($table['total'], 1) as $total)
                            <td>{{ $total }}</td>
                        @endforeach
                    </tr></tfoot>
                </table>
            </div>
            @if (!empty($table['note']))
                <p class="sub">{{ $table['note'] }}</p>
            @endif
        </section>
    @endforeach
    @include('statement-pdf-data')
@endsection
