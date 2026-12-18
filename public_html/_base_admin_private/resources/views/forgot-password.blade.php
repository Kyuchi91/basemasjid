@extends('layout')
@section('title', 'Lupa kata laluan')
@section('content')
    <section class="panel auth-card">
        @include('auth-brand')
        <h2>Lupa kata laluan?</h2>
        <p class="sub">Masukkan e-mel yang digunakan semasa mendaftar.</p>
        <form method="post" action="{{ route('password.email') }}" class="book-form">
            @csrf
            <label>E-mel<input type="email" name="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" required autofocus></label>
            <button class="btn" type="submit">Hantar kod pengesahan</button>
        </form>
        <p class="auth-foot"><a href="{{ route('login') }}">Kembali ke log masuk</a></p>
    </section>
@endsection
