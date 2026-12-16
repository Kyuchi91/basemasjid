@if ($records->previousPageUrl() || $records->nextPageUrl())
    <nav class="book-pagination" aria-label="Pages">
        @if ($records->previousPageUrl())<a class="btn alt sm" href="{{ $records->previousPageUrl() }}">Previous</a>@endif
        @if ($records->nextPageUrl())<a class="btn alt sm" href="{{ $records->nextPageUrl() }}">Next</a>@endif
    </nav>
@endif
