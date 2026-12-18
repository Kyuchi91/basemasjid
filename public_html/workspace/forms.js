/* Shared document line editors. Prices use sen for totals. */
const customerPhoneField = value =>
    `<label>Customer phone (optional)<input id="document-phone" type="tel" maxlength="40" value="${esc(value)}"></label>`;

function bankAccountField(id, method, selected) {
    const cash = method === 'cash';
    return `<label ${cash ? 'hidden' : ''}>Bank account<select id="${id}" ${cash ? 'disabled' : ''} required>
      ${S.bankAccounts.map(account => `<option value="${esc(account.code)}" ${account.code === selected ? 'selected' : ''}>${esc(account.name)}</option>`).join('')}
    </select></label>`;
}
const paymentFields = initial => `<div class="fg"><label>Payment method<select id="paid-method" data-bank-picker="paid-account">
    <option value="cash" ${initial === 'cash' ? 'selected' : ''}>Cash</option>
    <option value="bank" ${initial === 'bank' ? 'selected' : ''}>Bank transfer</option>
    <option value="qr">QR Code</option>
</select></label>${bankAccountField('paid-account', initial)}<label>Payment reference (optional)<input id="payment-reference" maxlength="120"></label></div>`;
const paymentInput = () => ({
    method: at('paid-method'), account: at('paid-method') === 'cash' ? null : at('paid-account'),
    payment_reference: at('payment-reference') || null,
});

const discountFields = () => `<div class="fg"><label>Discount<select id="discount-type">
    <option value="">No discount</option><option value="fixed">Fixed amount (MYR)</option><option value="percent">Percentage</option>
</select></label><label>Discount value<input id="discount-value" type="number" min="0" step="0.01" disabled></label></div>`;
const discountInput = () => ({ discount_type: at('discount-type') || null, discount_value: at('discount-type') ? at('discount-value') : null });
const totals = id => `<div class="row"><span>Subtotal</span><b id="document-subtotal">RM0.00</b></div>
  <div class="row" id="discount-summary" hidden><span>Discount</span><b id="document-discount">RM0.00</b></div>
  <div class="row" id="tax-summary" hidden><span>SST</span><b id="document-tax">RM0.00</b></div>
  <div class="row"><span>Total</span><b id="${id}">RM0.00</b></div>`;

function updateTotals(id, subtotal, taxRate = 0) {
    const input = $('#discount-value');
    const type = $('#discount-type')?.value;
    const value = Number(input?.value || 0);
    if (input) {
        input.disabled = !type;
        input.required = !!type;
        input.max = type === 'percent' ? '100' : String(subtotal / 100);
    }
    const discount = type === 'percent' ? Math.round(subtotal * value / 100) : type ? Math.round(value * 100) : 0;
    const net = Math.max(0, subtotal - discount);
    const tax = Math.round(net * taxRate / 100);
    $('#document-subtotal').textContent = money(subtotal / 100);
    $('#discount-summary').hidden = !discount;
    $('#document-discount').textContent = money(discount / 100);
    $('#tax-summary').hidden = !tax;
    $('#document-tax').textContent = money(tax / 100);
    $(id).textContent = money((net + tax) / 100);
}

const productTracksStock = product => product[7] !== false;
const productAvailable = product => !productTracksStock(product) || product[2] > 0;

function documentLine(mode) {
    const quick = mode === 'sale';
    const canCustomize = quick && S.quickSaleCustom;
    const custom = canCustomize && !S.prod.some(productAvailable);
    return `<div class="entry-line">
      <div class="entry-line-fields document-item-fields">
        <label class="line-product-field">Product<select class="qp" ${quick ? 'required' : ''}>
          <option value="">${quick ? 'Select product' : 'Custom line'}</option>
          ${canCustomize ? `<option value="custom" ${custom ? 'selected' : ''}>Custom line</option>` : ''}
          ${S.prod.map(p => `<option value="${p[6]}" ${productAvailable(p) ? '' : 'disabled'}>${esc(p[0])} · ${money(p[1])}</option>`).join('')}
        </select></label>
        ${!quick || canCustomize ? `<label class="custom-item" ${quick && !custom ? 'hidden' : ''}>Item name<input class="line-name" maxlength="160" required ${quick && !custom ? 'disabled' : ''}></label>` : ''}
        ${quick ? '' : '<label class="line-description-field">Description (optional)<input class="line-description" data-invoice-description maxlength="160" placeholder="e.g. Includes installation"></label>'}
        <label class="line-price-field" ${quick && !custom ? 'hidden' : ''}>Unit price (MYR)<input class="qprice" data-invoice-price type="number" min="0.01" step="0.01" ${quick ? 'inputmode="decimal" max="99999999.99"' : ''} required ${quick && !custom ? 'disabled' : ''}></label>
        <label>Quantity<input class="qq" data-invoice-quantity type="number" min="1" max="10000" value="1" required></label>
      </div>
      <div class="row"><strong class="qs">RM0.00</strong><button type="button" class="btn alt sm" data-remove-line>Remove line</button></div>
    </div>`;
}

const selectedProduct = row => S.prod.find(p => p[6] === Number(row.querySelector('.qp').value));
const effectivePrice = row => Number(row.querySelector('.qprice:enabled')?.value ?? selectedProduct(row)?.[1] ?? 0);
const lineSubtotal = row => Math.round(effectivePrice(row) * 100) * Number(row.querySelector('.qq').value);
function collectLines(container) {
    return [...container.children].map(row => ({
        product_id: selectedProduct(row)?.[6] ?? null,
        name: row.querySelector('.line-name:enabled')?.value.trim(),
        description: row.querySelector('.line-description')?.value.trim(),
        quantity: row.querySelector('.qq').value,
        price: row.querySelector('.qprice:enabled')?.value
    }));
}

function connectLines(container, add, mode, change) {
    function refresh() {
        const lines = [...container.children];
        for (const line of lines) {
            line.querySelector('.qs').textContent = money(lineSubtotal(line) / 100);
            line.querySelector('[data-remove-line]').disabled = lines.length <= 1;
        }
        add.disabled = lines.length >= 20 || (mode === 'sale' && !S.quickSaleCustom && !S.prod.some(productAvailable));
        change(lines.reduce((sum, line) => sum + lineSubtotal(line), 0), lines.length);
    }

    container.addEventListener('input', event => {
        if (event.target.matches('.qp')) {
            const row = event.target.closest('.entry-line');
            const product = selectedProduct(row);
            const name = row.querySelector('.line-name');
            const price = row.querySelector('.qprice');
            const showCustom = mode === 'sale' ? event.target.value === 'custom' : !product;
            if (name) name.disabled = name.closest('label').hidden = !showCustom;
            if (mode === 'sale') {
                const variable = Boolean(product?.[8]);
                const label = price.closest('label');
                price.disabled = label.hidden = !(showCustom || variable);
                label.classList.toggle('quick-variable-price', variable);
                price.value = variable ? Number(product[1]).toFixed(2) : '';
            } else if (product) {
                price.value = Number(product[1]).toFixed(2);
            }
        }
        refresh();
    });
    container.addEventListener('click', event => {
        const button = event.target.closest('[data-remove-line]');
        if (!button || button.disabled) return;
        button.closest('.entry-line').remove();
        add.focus();
        refresh();
    });
    add.onclick = () => {
        if (add.disabled) return;
        container.insertAdjacentHTML('beforeend', documentLine(mode));
        tr(container.lastElementChild);
        container.lastElementChild.querySelector('input, select').focus();
        refresh();
    };
    refresh();
    return refresh;
}

function validDialog() {
    const invalid = $('#dlg').querySelector('input:invalid, select:invalid');
    if (invalid) invalid.reportValidity();
    return !invalid;
}

const prow = () => `<div class="pr"><input class="pn" placeholder="e.g. Bonsai stock" aria-label="Item name"><button type="button" class="qx" aria-label="Remove item">×</button></div>`;

const padd = () => { const b = $('#pi'); if (!b)
    return; b.insertAdjacentHTML('beforeend', prow()); tr(b); b.lastElementChild.querySelector('input').focus(); };

document.getElementById('dlg').addEventListener('click', e => { if (e.target.id == 'padd')
    padd(); const r = e.target.classList.contains('qx') && e.target.closest('.pr'); if (r && document.querySelectorAll('#dlg .pr').length > 1)
    r.remove(); });

document.getElementById('dlg').addEventListener('keydown', e => { if (e.key == 'Enter' && e.target.classList.contains('pn')) {
    e.preventDefault();
    padd();
} });

const AVS = ['avatar-emma', 'avatar-liam', 'avatar-sophia', 'avatar-noah', 'cat', 'bonsai', ''], AVN = { 'avatar-emma': 'Emma', 'avatar-liam': 'Liam', 'avatar-sophia': 'Sophia', 'avatar-noah': 'Noah', 'cat': 'Cat', 'bonsai': 'Bonsai', '': 'Initials' };

const avitem = k => k ? `<img data-i="${k}" alt="">` : '<span class="av">Aa</span>';

document.getElementById('dlg').addEventListener('change', e => { if (e.target.id == 'cav') {
    $('#avp').innerHTML = avitem(e.target.value);
    paint();
} });

let PIMG = null;

function setPImg(f) { if (!f)
    return; if (!/^image\//.test(f.type))
    return toast('Please choose an image file'); const r = new FileReader(); r.onload = () => { const im = new Image(); im.onload = () => { const k = Math.min(1, 400 / Math.max(im.width, im.height)), c = document.createElement('canvas'); c.width = Math.max(1, Math.round(im.width * k)); c.height = Math.max(1, Math.round(im.height * k)); const x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); x.drawImage(im, 0, 0, c.width, c.height); PIMG = c.toDataURL('image/jpeg', .85); const p = document.getElementById('pip'); if (p)
    p.innerHTML = `<img src="${PIMG}" alt="">`; }; im.onerror = () => toast('Please choose an image file'); im.src = r.result; }; r.readAsDataURL(f); }

document.getElementById('dlg').addEventListener('click', e => { if (e.target.id == 'pimgRm') {
    PIMG = null;
    const p = document.getElementById('pip');
    if (p)
        p.textContent = '🌱';
    const i = document.getElementById('pimgIn');
    if (i)
        i.value = '';
} });

function toast(m) { const e = $('#toast'); e.textContent = t(m); e.classList.add('show'); clearTimeout(toast.t); toast.t = setTimeout(() => e.classList.remove('show'), 2400); }

function modal(title, fields, btn, ok, {fullScreen = false, list = null} = {}) {
    const d = $('#dlg');
    d.toggleAttribute('data-full-screen', fullScreen || Boolean(list));
    d.setAttribute('aria-labelledby', 'workspace-dialog-title');
    const body = fullScreen || list ? `<div class="modal-fields">${fields}</div>` : fields;
    const heading = `<h2 id="workspace-dialog-title">${title}</h2>`;
    const header = list
        ? `<header class="modal-list-header">${heading}<button class="btn alt sm" type="button" data-form-list="${list[0]}">${list[1]}</button></header>`
        : heading;
    d.innerHTML = `${header}${body}<p class="form-error" role="alert" hidden></p><div class="acts"><button class="btn alt" data-close>Cancel</button><button class="btn" id="go">${btn}</button></div>`;
    d.showModal();
    tr(d);
    paint();
    const button = $('#go');
    button.onclick = async () => {
        const notice = d.querySelector('.form-error');
        notice.hidden = true;
        const alternatives = d.querySelectorAll('[data-close], [data-form-list]');
        const preventCancel = event => event.preventDefault();
        d.addEventListener('cancel', preventCancel);
        alternatives.forEach(control => { control.disabled = true; });
        setButtonBusy(button, true);
        try {
            if (await ok() !== false && d.open) d.close();
        } catch (error) {
            notice.textContent = t(error.message);
            notice.hidden = false;
            notice.scrollIntoView({ block: 'center' });
        } finally {
            setButtonBusy(button, false);
            alternatives.forEach(control => { control.disabled = false; });
            d.removeEventListener('cancel', preventCancel);
        }
    };
}

