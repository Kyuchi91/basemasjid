@if (session('status'))
    <p class="panel book-message" role="status">{{ session('status') }}</p>
@endif
@if ($errors->any())
    <div class="panel book-message error" role="alert">
        <strong>Sila semak maklumat dalam borang ini.</strong>
        <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
