@extends('layout')
@section('title', 'POS cashiers')
@section('content')
<div class="book-heading">
    <h1>POS cashiers</h1><a href="{{ route('home') }}#preferences">Back to settings</a>
</div>
<section class="panel">
    <h2>Add a cashier</h2>
    <p>Use a unique email. Cashiers sign in at <a href="{{ route('pos.login') }}">{{ route('pos.login') }}</a>.</p>
    <form method="post" action="{{ route('pos.staff.create') }}" class="book-form">
        @csrf
        <label>Name<input name="name" value="{{ old('name') }}" maxlength="255" required></label>
        <label>Email<input type="email" name="email" value="{{ old('email') }}" maxlength="255" required></label>
        <label>Password (at least 12 characters)<input type="password" name="password" minlength="12" maxlength="72" autocomplete="new-password" required></label>
        <label>Confirm password<input type="password" name="password_confirmation" minlength="12" maxlength="72" autocomplete="new-password" required></label>
        <button class="btn" type="submit">Create cashier</button>
    </form>
</section>
<section class="panel staff-list" style="margin-top:18px">
    <h2>Cashier accounts</h2>
    @forelse ($staff as $cashier)
        <div class="row">
            <div><strong>{{ $cashier->name }}</strong><p>{{ $cashier->email }}</p></div>
            <form method="post" action="{{ route('pos.staff.access', $cashier->id) }}">
                @csrf
                <input type="hidden" name="enabled" value="{{ $cashier->pos_enabled ? 0 : 1 }}">
                <button type="submit" class="btn alt">{{ $cashier->pos_enabled ? 'Disable access' : 'Enable access' }}</button>
            </form>
        </div>
    @empty
        <p>No cashier accounts yet.</p>
    @endforelse
</section>
@endsection
