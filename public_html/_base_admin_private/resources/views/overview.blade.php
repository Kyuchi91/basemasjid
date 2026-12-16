@extends('layout')
@section('title', 'Overview')
@section('content')
    <section class="hero book-hero">
        <img src="{{ asset('art/cat.png') }}" alt="" width="80" height="80">
        <div><h1>Overview</h1><p class="sub">{{ $branding['company'] }} · MYR</p></div>
        <a class="btn" href="{{ route('invoices') }}">New invoice</a>
    </section>
    <div class="book-grid three">
        @foreach ([
            ['coins', 'Cash and bank', $cash, 'journal'],
            ['package', 'Customer invoices unpaid', $receivable, 'invoices'],
            ['customers', 'Supplier balances unpaid', $payable, 'suppliers'],
        ] as [$icon, $label, $amount, $route])
            <a class="panel book-stat" href="{{ route($route) }}">
                <img src="{{ asset('art/'.$icon.'.png') }}" alt="" width="48" height="48">
                <div><small>{{ $label }}</small><strong>RM {{ \App\Domain\Money::decimal($amount, true) }}</strong></div>
            </a>
        @endforeach
    </div>
    <section class="panel">
        <div class="book-heading"><h2>Recent journal entries</h2><a href="{{ route('journal') }}">Open journal</a></div>
        @forelse ($entries as $entry)
            <p class="book-recent"><span>{{ $entry->posted_on }}</span> <strong>{{ $entry->memo }}</strong></p>
        @empty
            <p class="sub">No journal entries yet. Issue an invoice, record a supplier balance, or add a cash or bank transaction.</p>
        @endforelse
    </section>
@endsection
