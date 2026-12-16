@extends('layout')
@section('title', 'Settings')
@section('content')
    <h1>Settings</h1>
    <section class="panel">
        <h2>Company appearance</h2>
        <form action="{{ route('settings.save') }}" method="post" class="book-form">
            @csrf
            <div class="book-fields">
                <label>Mosque or surau name<input name="company" maxlength="100" value="{{ old('company', $branding['company']) }}" required></label>
                <label>Theme<select name="theme">@foreach ($themes as $key => $theme)
                    <option value="{{ $key }}" @selected(old('theme', $branding['theme']) === $key)>{{ $theme }}</option>
                @endforeach</select></label>
            </div>
            <label>Invoice footer<textarea name="footer" rows="3" maxlength="300" placeholder="Payment instructions or contact details">{{ old('footer', $branding['footer']) }}</textarea></label>
            <button class="btn" type="submit">Save settings</button>
        </form>
    </section>
@endsection
