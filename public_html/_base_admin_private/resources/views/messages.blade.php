@if (session('status'))
    <p class="panel book-message" role="status">{{ session('status') }}</p>
@endif
@if ($errors->any())
    <div class="panel book-message error" role="alert">
        <strong>Please check the form.</strong>
        <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
