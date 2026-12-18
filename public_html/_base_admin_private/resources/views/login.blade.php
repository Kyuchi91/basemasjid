@extends('layout')
@section('title', 'Log masuk')
@section('content')
    <section class="panel auth-card">
        @include('auth-brand')
        <h2>Log masuk</h2>
        <form method="post" action="{{ route('login.submit') }}" class="book-form">
            @csrf
            <label>Nombor telefon atau e-mel
                <input name="login" value="{{ old('login') }}" placeholder="0123456789 atau nama@contoh.my" maxlength="255" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus>
            </label>
            <label>Kata laluan<input type="password" name="password" autocomplete="current-password" required></label>
            <a class="auth-forgot" href="{{ route('password.request') }}">Lupa kata laluan?</a>
            <button class="btn" type="submit">Log masuk</button>
        </form>
        <p class="auth-foot">Pengguna baharu? <a href="{{ route('register') }}">Daftar akaun</a></p>
    </section>
@endsection
