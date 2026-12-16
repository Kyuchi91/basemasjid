@extends('layout')
@section('title', 'Accounts')
@section('content')
    <h1>Chart of accounts</h1>
    <section class="panel">
        <h2>Add account</h2>
        <form action="{{ route('accounts.add') }}" method="post" class="book-form">
            @csrf
            <div class="book-fields">
                <label>Code<input name="code" inputmode="numeric" pattern="[0-9]{3,12}" value="{{ old('code') }}" required></label>
                <label>Name<input name="name" maxlength="100" value="{{ old('name') }}" required></label>
                <label>Type<select name="type">@foreach (\App\Domain\Books::TYPES as $type)
                    <option value="{{ $type }}" @selected(old('type') === $type)>{{ ucfirst($type) }}</option>
                @endforeach</select></label>
            </div>
            <button class="btn" type="submit">Add account</button>
        </form>
    </section>
    <section class="panel">
        <div class="book-table">
            <table>
                <thead><tr><th>Code</th><th>Account</th><th>Type</th></tr></thead>
                <tbody>@foreach ($accounts as $account)
                    <tr><td>{{ $account->code }}</td><td>{{ $account->name }}</td><td>{{ ucfirst($account->type) }}</td></tr>
                @endforeach</tbody>
            </table>
        </div>
    </section>
@endsection
