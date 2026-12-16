@extends('layout')
@section('title', 'Tandatangan Penyata')
@section('content')
    @php($signers = json_decode($branding['statement_signatories'] ?? '{}', true) ?? [])
    <div class="book-heading" lang="ms">
        <h1>Tandatangan Penyata</h1>
        <div class="book-actions">
            <a class="btn alt" href="{{ route('home') }}#preferences">Kembali ke Tetapan</a>
            <a class="btn alt" href="{{ route('reports.monthly-statement') }}">Penyata Bulanan</a>
        </div>
    </div>
    <section class="panel" lang="ms">
        <form class="book-form" method="post" action="{{ route('settings.statement-signatures.save') }}">
            @csrf
            <div class="book-grid statement-signature-fields">
                <fieldset>
                    <legend>Disediakan oleh</legend>
                    <label>Nama bendahari <input name="treasurer_name" maxlength="100" value="{{ old('treasurer_name', $signers['treasurer_name'] ?? '') }}"></label>
                    <label>Jawatan <input name="treasurer_position" maxlength="100" value="{{ old('treasurer_position', $signers['treasurer_position'] ?? 'Bendahari') }}"></label>
                </fieldset>
                <fieldset>
                    <legend>Disahkan oleh</legend>
                    <label>Nama pengerusi <input name="chairperson_name" maxlength="100" value="{{ old('chairperson_name', $signers['chairperson_name'] ?? '') }}"></label>
                    <label>Jawatan <input name="chairperson_position" maxlength="100" value="{{ old('chairperson_position', $signers['chairperson_position'] ?? 'Pengerusi') }}"></label>
                </fieldset>
            </div>
            <button class="btn" type="submit">Simpan Butiran</button>
        </form>
    </section>
@endsection
