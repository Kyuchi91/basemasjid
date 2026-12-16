<div class="book-line" data-line>
    <label>Description<input name="items[{{ $index }}][description]" maxlength="160" value="{{ $item['description'] ?? '' }}" required></label>
    <label>Qty<input name="items[{{ $index }}][quantity]" type="number" min="1" max="10000" value="{{ $item['quantity'] ?? 1 }}" required></label>
    <label>Unit price (MYR)<input name="items[{{ $index }}][price]" inputmode="decimal" pattern="[0-9]{1,8}([.][0-9]{1,2})?" value="{{ $item['price'] ?? '' }}" placeholder="0.00" required></label>
    <button class="btn alt sm" type="button" aria-label="Remove invoice line" data-remove-line>×</button>
</div>
