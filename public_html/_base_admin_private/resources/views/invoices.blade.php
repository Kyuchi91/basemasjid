@extends('layout')
@section('title', 'Invoices')
@section('content')
    <div class="book-heading"><h1>Customer invoices</h1></div>
    <section class="panel">
        <h2>Issue invoice</h2>
        <form class="book-form" action="{{ route('invoices.issue') }}" method="post">
            @csrf
            <input type="hidden" name="request_id" value="{{ old('request_id', (string) \Illuminate\Support\Str::uuid()) }}">
            <div class="book-fields">
                <label>Customer name<input name="customer" maxlength="160" value="{{ old('customer') }}" required></label>
                <label>Customer phone (optional)<input type="tel" name="customer_phone" maxlength="40" value="{{ old('customer_phone') }}"></label>
                <label>Invoice date<input type="date" name="issued_on" max="{{ $today }}" value="{{ old('issued_on', $today) }}" required></label>
                <label>Due date (optional)<input type="date" name="due_on" value="{{ old('due_on') }}"></label>
            </div>
            <div data-lines>
                @foreach (old('items', [['description' => '', 'quantity' => 1, 'price' => '']]) as $i => $item)
                    @include('invoice-line', ['index' => $i, 'item' => $item])
                @endforeach
            </div>
            <template>@include('invoice-line', ['index' => 'INDEX', 'item' => ['description' => '', 'quantity' => 1, 'price' => '']])</template>
            <div class="book-actions">
                <button class="btn alt" type="button" data-add-line>Add line</button>
                <button class="btn" type="submit">Issue invoice</button>
            </div>
        </form>
    </section>
    <section class="panel">
        <h2>Issued invoices</h2>
        <div class="book-table">
            <table>
                <thead><tr><th>Invoice</th><th>Customer</th><th>Issued</th><th>Due</th><th>Total (MYR)</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($invoices as $invoice)
                        <tr><td><a href="{{ route('invoices.show', $invoice->id) }}">{{ \App\Domain\Books::invoiceNumber($invoice->id) }}</a></td><td>{{ $invoice->party }}</td>
                            <td>{{ $invoice->issued_on }}</td><td>{{ $invoice->due_on ?? '—' }}</td>
                            <td>{{ \App\Domain\Money::decimal($invoice->amount, true) }}</td><td><span class="chip {{ $invoice->paid_on ? '' : 'warn' }}">{{ $invoice->paid_on ? 'Paid' : 'Unpaid' }}</span></td></tr>
                    @empty
                        <tr><td colspan="6">No invoices yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('page-links', ['records' => $invoices])
    </section>
@endsection
