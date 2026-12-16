@extends('layout')
@section('title', 'Akaun Bank')
@section('content')
    <div class="book-heading" lang="ms">
        <h1>Akaun Bank</h1>
        <a class="btn alt" href="{{ route('home') }}#preferences">Kembali ke Tetapan</a>
    </div>
    <section class="panel" lang="ms">
        <h2>Tambah Akaun Bank</h2>
        <form method="post" action="{{ route('bank-accounts.add') }}" class="book-fields">
            @csrf
            <label>Nama akaun <input name="name" maxlength="100" placeholder="Contoh: Maybank – Tabung Am" required></label>
            <button class="btn" type="submit">Tambah Akaun</button>
        </form>
    </section>
    <section class="panel" lang="ms">
        <h2>Senarai Akaun Bank</h2>
        @foreach ($bankAccounts as $account)
            <form method="post" action="{{ route('bank-accounts.rename', $account->code) }}" class="book-fields book-line">
                @csrf
                @method('PATCH')
                <label>Nama akaun ({{ $account->code }}) <input name="name" value="{{ $account->name }}" maxlength="100" required></label>
                <button class="btn alt" type="submit">Simpan Nama</button>
            </form>
        @endforeach
    </section>
@endsection
