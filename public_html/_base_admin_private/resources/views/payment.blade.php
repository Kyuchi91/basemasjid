<form class="book-form book-payment" action="{{ route('payments', $document->id) }}" method="post">
    @csrf
    <div class="book-fields">
        <label>Payment date<input name="paid_on" type="date" min="{{ $document->issued_on }}" max="{{ $today }}" value="{{ $today }}" required></label>
        <label>Payment method<select name="method">@foreach (\App\Domain\Books::PAYMENT_METHODS as $code => $method)<option value="{{ $code }}">{{ $method }}</option>@endforeach</select></label>
        <label>Bank account<select name="account">
            <option value="">Default account</option>
            @foreach ($cashAccounts as $code => $name)
                @continue((string) $code === \App\Domain\Books::CASH)
                <option value="{{ $code }}">{{ $name }}</option>
            @endforeach
        </select></label>
        <label>Payment reference (optional)<input name="payment_reference" maxlength="120"></label>
    </div>
    <button class="btn" type="submit">Record full payment</button>
</form>
