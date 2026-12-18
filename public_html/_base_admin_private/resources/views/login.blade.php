@extends('layout')
@section('title', 'Log masuk')
@section('content')
    <section class="panel">
        <img src="{{ asset('art/mosque.png') }}" alt="" width="62" height="62">
        <h1>{{ config('app.name') }}</h1>
        <form method="post" action="{{ route('login.submit') }}" class="book-form">
            @csrf
            <label>E-mel<input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus></label>
            <label>Kata laluan<input type="password" name="password" autocomplete="current-password" required></label>
            <button class="btn" type="submit">Log masuk</button>
        </form>
    </section>
@endsection
