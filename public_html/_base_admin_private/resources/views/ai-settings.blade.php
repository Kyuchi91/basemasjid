@extends('layout')
@section('title', 'Sambungan AI')
@section('content')
    <div class="book-heading" lang="ms">
        <h1>Sambungan AI</h1>
        <a class="btn alt" href="{{ route('home') }}#preferences">Kembali ke Tetapan</a>
    </div>
    <section class="panel" lang="ms">
        <h2>Google Gemini</h2>
        <p class="sub">Akaun anda · {{ auth()->user()->email }}. Kunci ini hanya digunakan untuk permintaan AI anda dan tidak disertakan dalam sandaran masjid.</p>
        <p>{{ $configured ? 'Kunci API peribadi anda telah disimpan.' : 'Simpan kunci API anda untuk menyediakan sambungan Gemini.' }}</p>
        <p class="sub">Dapatkan kunci di <a href="https://aistudio.google.com/app/apikey" target="_blank" rel="noopener noreferrer">Google AI Studio</a>. Ujian sambungan hanya menyemak akses Gemini tanpa menghantar rekod masjid.</p>
        <form class="book-fields" method="post" action="{{ route('settings.ai.save') }}">
            @csrf
            <label>{{ $configured ? 'Kunci API Gemini baharu' : 'Kunci API Gemini' }}
                <input type="password" name="gemini_api_key" maxlength="512" required autocomplete="new-password" spellcheck="false" autocapitalize="off">
            </label>
            <button class="btn" type="submit">{{ $configured ? 'Ganti Kunci' : 'Simpan Kunci' }}</button>
        </form>
        @if ($configured)
            <div class="book-actions book-line">
                <form method="post" action="{{ route('settings.ai.test') }}">
                    @csrf
                    <button class="btn alt" type="submit">Uji Sambungan</button>
                </form>
                <form method="post" action="{{ route('settings.ai.clear') }}">
                    @csrf
                    @method('DELETE')
                    <button class="btn alt" type="submit">Buang Kunci</button>
                </form>
            </div>
        @endif
    </section>
@endsection
