@extends('layout')
@section('title', 'Daftar akaun')
@section('content')
    <section class="panel auth-card">
        @include('auth-brand')
        <p class="auth-step">Langkah 1 daripada 2</p>
        <h2>Daftar akaun</h2>
        <p class="sub">Gunakan e-mel yang didaftarkan untuk kunci anda. Kami akan menghantar kod pengesahan ke alamat ini.</p>
        <form method="post" action="{{ route('register.start') }}" class="book-form">
            @csrf
            <label>E-mel<input type="email" name="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" required autofocus></label>
            <label>Kunci pengaktifan<input name="activation_key" maxlength="80" autocomplete="off" spellcheck="false" autocapitalize="characters" required></label>
            <p class="sub">Dapatkan kunci sekali guna daripada pentadbir Base Masjid.</p>
            <button class="btn" type="submit">Hantar kod pengesahan</button>
        </form>
        <p class="auth-foot">Sudah berdaftar? <a href="{{ route('login') }}">Log masuk</a></p>
    </section>
@endsection
