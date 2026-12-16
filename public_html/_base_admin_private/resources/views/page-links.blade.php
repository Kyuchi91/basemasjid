@if ($records->previousPageUrl() || $records->nextPageUrl())
    <nav class="book-pagination" aria-label="Halaman">
        @if ($records->previousPageUrl())<a class="btn alt sm" href="{{ $records->previousPageUrl() }}">Sebelumnya</a>@endif
        @if ($records->nextPageUrl())<a class="btn alt sm" href="{{ $records->nextPageUrl() }}">Seterusnya</a>@endif
    </nav>
@endif
