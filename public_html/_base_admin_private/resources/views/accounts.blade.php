@extends('layout')
@section('title', 'Akaun')
@section('content')
    @php
        $types = ['asset' => 'Aset', 'liability' => 'Liabiliti', 'equity' => 'Ekuiti', 'income' => 'Pendapatan', 'expense' => 'Perbelanjaan'];
    @endphp
    <div class="book-heading"><h1>Carta Akaun</h1>
        <a class="btn alt" href="{{ route('home') }}#preferences">Kembali ke Tetapan</a>
    </div>
    <section class="panel">
        <h2>Tambah akaun</h2>
        <form action="{{ route('accounts.add') }}" method="post" class="book-form">
            @csrf
            <div class="book-fields">
                <label>Kod<input name="code" inputmode="numeric" pattern="[0-9]{3,12}" value="{{ old('code') }}" required></label>
                <label>Nama<input name="name" maxlength="100" value="{{ old('name') }}" required></label>
                <label>Jenis<select name="type">@foreach (\App\Domain\Books::TYPES as $type)
                    <option value="{{ $type }}" @selected(old('type') === $type)>{{ $types[$type] ?? $type }}</option>
                @endforeach</select></label>
            </div>
            <button class="btn" type="submit">Tambah akaun</button>
        </form>
    </section>
    <section class="panel">
        <div class="book-table">
            <table>
                <thead><tr><th>Kod</th><th>Akaun</th><th>Jenis</th></tr></thead>
                <tbody>@foreach ($accounts as $account)
                    <tr><td>{{ $account->code }}</td><td>{{ $account->name }}</td><td>{{ $types[$account->type] ?? $account->type }}</td></tr>
                @endforeach</tbody>
            </table>
        </div>
    </section>
@endsection
