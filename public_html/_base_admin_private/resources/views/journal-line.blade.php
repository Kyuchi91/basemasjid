<div class="book-line" data-line>
    <label>Akaun<select name="lines[{{ $index }}][code]" required>
        <option value="">Pilih akaun</option>
        @foreach ($journalAccounts as $account)
            <option value="{{ $account->code }}" @selected(($line['code'] ?? '') == $account->code)>{{ $account->code }} · {{ $account->name }}</option>
        @endforeach
    </select></label>
    <label>Debit (RM)<input name="lines[{{ $index }}][debit]" inputmode="decimal" pattern="[0-9]{1,8}([.][0-9]{1,2})?" value="{{ $line['debit'] ?? '' }}" placeholder="0.00"></label>
    <label>Kredit (RM)<input name="lines[{{ $index }}][credit]" inputmode="decimal" pattern="[0-9]{1,8}([.][0-9]{1,2})?" value="{{ $line['credit'] ?? '' }}" placeholder="0.00"></label>
    <button class="btn alt sm" type="button" aria-label="Padam baris jurnal" data-remove-line>×</button>
</div>
