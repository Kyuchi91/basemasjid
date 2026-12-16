@extends('layout')
@section('title', 'Journal')
@section('content')
    <div class="book-heading"><h1>Journal</h1><a class="btn alt" href="{{ route('journal.export') }}">Export CSV</a></div>
    <div class="book-grid">
        <section class="panel">
            <h2>Cash or bank transaction</h2>
            <form action="{{ route('journal.movement') }}" method="post" class="book-form" data-movement>
                @csrf
                <input type="hidden" name="request_id" value="{{ old('direction') ? old('request_id') : (string) \Illuminate\Support\Str::uuid() }}">
                <label>Description<input name="memo" value="{{ old('direction') ? old('memo') : '' }}" maxlength="200" required></label>
                <div class="book-fields">
                    <label>Date<input name="posted_on" type="date" max="{{ $today }}" value="{{ old('direction') ? old('posted_on', $today) : $today }}" required></label>
                    <label>Direction<select name="direction">
                        <option value="in" @selected(old('direction') === 'in')>Money in</option>
                        <option value="out" @selected(old('direction') === 'out')>Money out</option>
                    </select></label>
                </div>
                <div class="book-fields">
                    <label>Account<select name="account">@foreach ($cashAccounts as $code => $name)<option value="{{ $code }}" @selected(old('account') == $code)>{{ $name }}</option>@endforeach</select></label>
                    <label>Amount (MYR)<input name="amount" inputmode="decimal" pattern="[0-9]{1,8}([.][0-9]{1,2})?" value="{{ old('amount') }}" required></label>
                </div>
                <label>Category<select name="category" required>
                    @foreach ($categories as $category)
                        <option value="{{ $category->code }}" data-category="{{ $category->type }}" @selected(old('category') == $category->code)>{{ $category->name }}</option>
                    @endforeach
                </select></label>
                <button class="btn" type="submit">Post transaction</button>
            </form>
        </section>
        <section class="panel" id="manual-entry">
            <h2>Manual journal entry</h2>
            <form action="{{ route('journal.post') }}" method="post" class="book-form" data-min-lines="2">
                @csrf
                <input type="hidden" name="request_id" value="{{ old('lines') ? old('request_id') : (string) \Illuminate\Support\Str::uuid() }}">
                <div class="book-fields">
                    <label>Date<input name="posted_on" type="date" max="{{ $today }}" value="{{ old('lines') ? old('posted_on', $today) : $today }}" required></label>
                    <label>Description<input name="memo" value="{{ old('lines') ? old('memo') : '' }}" maxlength="200" required></label>
                </div>
                <div data-lines>
                    @foreach (old('lines', [[], []]) as $i => $line)
                        @include('journal-line', ['index' => $i, 'line' => $line])
                    @endforeach
                </div>
                <template>@include('journal-line', ['index' => 'INDEX', 'line' => []])</template>
                <div class="book-actions">
                    <button class="btn alt" type="button" data-add-line>Add line</button>
                    <button class="btn" type="submit">Post entry</button>
                </div>
            </form>
        </section>
    </div>
    <section class="panel">
        <h2>Posted entries</h2>
        @forelse ($entries as $entry)
            <details class="book-entry">
                <summary><span>{{ $entry->posted_on }} · JE-{{ $entry->id }}</span> <strong>{{ $entry->memo }}</strong></summary>
                <div class="book-table">
                    <table>
                        <thead><tr><th>Account</th><th>Debit (MYR)</th><th>Credit (MYR)</th></tr></thead>
                        <tbody>@foreach ($lines[$entry->id] as $line)
                            <tr><td>{{ $line->code }} · {{ $line->name }}</td>
                                <td>{{ \App\Domain\Money::decimal($line->debit, true) }}</td>
                                <td>{{ \App\Domain\Money::decimal($line->credit, true) }}</td></tr>
                        @endforeach</tbody>
                    </table>
                </div>
            </details>
        @empty
            <p class="sub">No entries posted yet.</p>
        @endforelse
        @include('page-links', ['records' => $entries])
    </section>
@endsection
