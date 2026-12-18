@extends('layout')
@section('title', 'Tetapkan kata laluan')
@section('content')
    <section class="panel auth-card">
        @include('auth-brand')
        <h2>Tetapkan kata laluan</h2>
        <p class="sub">Jika e-mel anda berdaftar, semak peti masuk dan folder spam untuk kod pengesahan.</p>
        <form method="post" action="{{ route('password.update') }}" class="book-form">
            @csrf
            @include('email-code')
            @include('new-password')
            <button class="btn" type="submit">Simpan kata laluan</button>
        </form>
        <p class="auth-foot"><a href="{{ route('password.request') }}">Minta kod baharu</a> · <a href="{{ route('login') }}">Log masuk</a></p>
    </section>
@endsection
