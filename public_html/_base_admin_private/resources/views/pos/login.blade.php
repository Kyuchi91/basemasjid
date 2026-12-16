@extends('pos.layout')
@section('title', 'Log masuk juruwang')
@section('content')
<main>
    <section class="panel pos-auth">
        <h1>Log masuk juruwang</h1>
        @include('messages')
        <form method="post" action="{{ route('pos.login.submit') }}" class="pos-form">
            @csrf
            <label>E-mel<input type="email" name="email" value="{{ old('email') }}" maxlength="255" autocomplete="username" required autofocus></label>
            <label>Kata laluan<input type="password" name="password" autocomplete="current-password" required></label>
            <button type="submit" class="action">Log masuk</button>
        </form>
    </section>
</main>
@endsection
