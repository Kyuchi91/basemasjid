@extends('layout')
@section('title', 'Aktifkan akaun')
@section('content')
    <section class="panel auth-card">
        @include('auth-brand')
        <p class="auth-step">Langkah 2 daripada 2</p>
        <h2>{{ $joining ? 'Sertai masjid anda' : 'Aktifkan akaun masjid' }}</h2>
        <p class="sub">Kod dihantar ke <strong>{{ $email }}</strong>. Semak juga folder spam.</p>
        <form method="post" action="{{ route('register.store') }}" class="book-form">
            @csrf
            @include('email-code')
            @unless ($joining)
                <label>Nama masjid atau surau<input name="mosque_name" value="{{ old('mosque_name') }}" maxlength="160" autocomplete="organization" required></label>
            @endunless
            <label>Nama penuh anda<input name="name" value="{{ old('name') }}" maxlength="120" autocomplete="name" required></label>
            <label>Nombor telefon<input name="phone" type="tel" placeholder="0123456789" autocomplete="tel" maxlength="32" value="{{ old('phone') }}" required>
                <small class="sub">Gunakan nombor ini atau e-mel anda untuk log masuk.</small>
            </label>
            @include('new-password')
            <button class="btn" type="submit">Aktifkan akaun</button>
        </form>
        <p class="auth-foot"><a href="{{ route('register') }}">Minta kod baharu</a> · <a href="{{ route('login') }}">Log masuk</a></p>
    </section>
@endsection
