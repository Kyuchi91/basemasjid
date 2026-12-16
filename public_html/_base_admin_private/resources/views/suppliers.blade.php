@extends('layout')
@section('title', 'Suppliers')
@section('content')
    <h1>Supplier balances</h1>
    <section class="panel">
        <h2>Record amount owed</h2>
        <form class="book-form" action="{{ route('suppliers.owe') }}" method="post">
            @csrf
            <input type="hidden" name="request_id" value="{{ old('request_id', (string) \Illuminate\Support\Str::uuid()) }}">
            <div class="book-fields">
                <label>Supplier name<input name="supplier" maxlength="160" value="{{ old('supplier') }}" required></label>
                <label>Reference number (optional)<input name="reference" maxlength="120" value="{{ old('reference') }}"></label>
                <label>Amount owed (MYR)<input name="amount" inputmode="decimal" pattern="[0-9]{1,8}([.][0-9]{1,2})?" value="{{ old('amount') }}" placeholder="0.00" required></label>
            </div>
            <button class="btn" type="submit">Record balance</button>
        </form>
    </section>
    <section class="panel">
        <h2>Recorded balances</h2>
        @forelse ($balances as $balance)
            <article class="book-supplier">
                <div class="book-heading">
                    <div><strong>{{ $balance->party }}</strong><p class="sub">{{ $balance->reference }} · {{ $balance->issued_on }}</p></div>
                    <div><strong>RM {{ \App\Domain\Money::decimal($balance->amount, true) }}</strong>
                        <span class="chip {{ $balance->paid_on ? '' : 'warn' }}">{{ $balance->paid_on ? 'Paid' : 'Unpaid' }}</span></div>
                </div>
                @if ($balance->paid_on)
                    <p class="sub">Settled on {{ $balance->paid_on }} via {{ $cashAccounts[$balance->paid_account] }}.</p>
                @else
                    <details><summary>Record payment</summary>@include('payment', ['document' => $balance])</details>
                @endif
            </article>
        @empty
            <p class="sub">No supplier balances yet.</p>
        @endforelse
        @include('page-links', ['records' => $balances])
    </section>
@endsection
