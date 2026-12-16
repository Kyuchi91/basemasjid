@extends('layout')
@section('title', 'Create administrator')
@section('content')
    <section class="panel">
        <img src="{{ asset('art/castle.png') }}" alt="" width="62" height="62">
        <h1>Create your admin account</h1>
        <form method="post" action="{{ route('setup.store') }}" class="book-form">
            @csrf
            <label>Name<input name="name" value="{{ old('name') }}" autocomplete="name" maxlength="255" required autofocus></label>
            <label>Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" required></label>
            <label>Password<input type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" aria-describedby="setup-password-limit" required></label>
            <p id="setup-password-limit">Use at least 12 characters.</p>
            <label>Confirm password<input type="password" name="password_confirmation" autocomplete="new-password" minlength="12" maxlength="72" required></label>
            <button class="btn" type="submit">Create account</button>
        </form>
    </section>
@endsection
