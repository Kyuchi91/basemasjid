'use strict';

const get = id => document.getElementById(id);
const page = get('stall-pos');
const payment = get('payment');
const done = get('done');
const cash = get('cash');
const cart = new Map();
const money = cents => 'RM' + (cents / 100).toFixed(2);
const escaped = value => String(value).replace(/[&<>"']/g, char =>
    ({'&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;'})[char]);
const storageKey = 'base-admin:stall-pos:' + page.dataset.cashierId;
let products = JSON.parse(get('pos-catalog').textContent);
let method = 'cash';
let pending = loadPending();
let saving = false;
let pricing = null;
const priceDialog = get('item-price');
const priceInput = get('item-price-value');

function loadPending() {
    try {
        const order = JSON.parse(sessionStorage.getItem(storageKey));
        if (order?.request_id && Array.isArray(order.items)) return order;
    } catch { /* Storage can be unavailable in private browser contexts. */ }
    return null;
}

function setPending(order) {
    pending = order;
    try {
        if (order) sessionStorage.setItem(storageKey, JSON.stringify(order));
        else sessionStorage.removeItem(storageKey);
    } catch { /* The current page still keeps the pending order. */ }
}

const lineKey = (id, price) => id + ':' + (price ?? '');
const productById = id => products.find(product => product.id === id);
const stockLimit = product => Math.min(10000, product.available ?? 10000);

function productQuantity(id) {
    return [...cart.values()].reduce((sum, row) => sum + (row.id === id ? row.quantity : 0), 0);
}

function lines() {
    return [...cart].flatMap(([key, row]) => {
        const product = productById(row.id);
        return product ? [{...product, key, quantity:row.quantity, priceOverride:row.price, cents:row.price ?? product.cents}] : [];
    });
}
function total() {
    return pending?.expected_total ?? lines().reduce((sum, p) => sum + p.cents * p.quantity, 0);
}
function notice(id, message) {
    const element = get(id);
    element.textContent = message;
    element.hidden = !message;
}
const cashAmount = () => Math.round(Number(cash.value) * 100);

async function printCompletedReceipt() {
    const button = get('print-receipt');
    const url = get('receipt-link').href;
    const number = get('receipt-number').textContent;
    if (button.disabled || !url || !number) return;

    setButtonBusy(button, true);
    notice('receipt-print-notice', '');
    try {
        const response = await fetch(url, {headers:{Accept:'text/html'},cache:'no-store',redirect:'error'});
        if (!response.ok) throw new Error();
        const receiptPage = new DOMParser().parseFromString(await response.text(), 'text/html');
        const receipt = receiptPage.querySelector('.thermal-receipt');
        const printControl = receiptPage.querySelector('[data-receipt-print]');
        if (!receipt || printControl?.dataset.receiptPrint !== number) throw new Error();
        if (!done.open || get('receipt-link').href !== url) return;
        button.dataset.printLogo = printControl.dataset.printLogo || '';
        button.dataset.paperWidth = printControl.dataset.paperWidth || '80';
        await printDocument(receipt, button, number);
    } catch {
        if (done.open && get('receipt-link').href === url) {
            notice('receipt-print-notice', 'Cetakan tidak dapat dibuka. Cuba lagi atau pilih Lihat resit.');
        }
    } finally {
        setButtonBusy(button, false);
    }
}

function renderCatalog() {
    const term = get('search').value.trim().toLocaleLowerCase('ms');
    const found = products.filter(p => p.name.toLocaleLowerCase('ms').includes(term));
    notice('no-products', found.length ? '' : 'Tiada produk yang sepadan.');
    get('products').innerHTML = found.map(p => {
        const name = escaped(p.name);
        const quantity = productQuantity(p.id);
        const canAdd = !pending && quantity < stockLimit(p) && (quantity || cart.size < 20);
        const price = p.variablePrice ? 'Harga ikut pesanan' : money(p.cents);
        const out = p.available === 0;
        return `<div class="product-entry" data-entry="${p.id}">
          <button class="product stall-product" type="button" data-step="1" data-added="${!!quantity}" aria-label="Tambah ${name}, ${price}" ${canAdd ? '' : 'disabled'}>
            <strong>${name}</strong><span class="price">${price}${out ? ' · Stok habis' : ''}</span>
            <span class="add" aria-hidden="true">${quantity || '+'}</span>
          </button>
          <div class="phone-quantity">
            <button type="button" data-step="-1" aria-label="Kurangkan ${name}" ${quantity && !pending && !p.variablePrice ? '' : 'disabled'}>−</button>
            <span aria-label="Kuantiti ${name}">${quantity || ''}</span>
            <button type="button" data-step="1" aria-label="Tambah ${name}" ${canAdd ? '' : 'disabled'}>+</button>
          </div>
        </div>`;
    }).join('');
}

function renderOrder() {
    const count = [...cart.values()].reduce((sum, row) => sum + row.quantity, 0);
    get('items').innerHTML = lines().map(p => {
        const name = escaped(p.name);
        return `<div class="row" data-line="${p.key}">
          <div><strong>${name}</strong>
          ${p.priceOverride !== null && !pending
              ? `<button class="pos-price-edit" type="button" data-edit-price aria-label="Ubah harga ${name}, ${money(p.cents)} seunit">${money(p.cents)} seunit</button>`
              : `<p>${money(p.cents)} seunit</p>`}</div>
          <div class="qty">
            <button type="button" data-step="-1" aria-label="Kurangkan ${name}" ${pending ? 'disabled' : ''}>−</button>
            <span>${p.quantity}</span>
            <button type="button" data-step="1" aria-label="Tambah ${name}" ${pending || productQuantity(p.id) >= stockLimit(p) ? 'disabled' : ''}>+</button>
          </div>
        </div>`;
    }).join('') || '<p class="empty">Ketik produk untuk mula menjual.</p>';
    get('cart-count').textContent = get('mobile-count').textContent = count + ' item';
    get('total').textContent = get('mobile-total').textContent = get('phone-total').textContent = money(total());
    get('phone-review').textContent = 'Pesanan · ' + count;
    get('checkout').textContent = get('phone-pay-label').textContent = pending ? 'Cuba semula' : 'Bayar';
    get('checkout').disabled = get('review').disabled = get('phone-pay').disabled = !count && !pending;
}

function render() {
    renderCatalog();
    renderOrder();
}

function changeQuantity(event) {
    const control = event.target.closest('[data-step]');
    if (!control || control.disabled || pending) return;

    const key = control.closest('[data-line]')?.dataset.line;
    const row = key ? cart.get(key) : null;
    const product = productById(row?.id ?? Number(control.closest('[data-entry]')?.dataset.entry));
    const step = Number(control.dataset.step);
    if (!product) return;
    if (!row && product.variablePrice) {
        if (step > 0 && productQuantity(product.id) < stockLimit(product)) startPrice(product);
        return;
    }

    const price = row?.price ?? null;
    const targetKey = lineKey(product.id, price);
    const quantity = (cart.get(targetKey)?.quantity || 0) + step;
    if (step > 0 && (productQuantity(product.id) >= stockLimit(product) || (!cart.has(targetKey) && cart.size >= 20))) return;

    if (quantity > 0) cart.set(targetKey, {id: product.id, quantity, price});
    else cart.delete(targetKey);
    render();
    if (event.detail === 0) {
        const selector = key ? `[data-line="${key}"]` : `[data-entry="${product.id}"]`;
        event.currentTarget.querySelector(`${selector} [data-step="${step}"]:enabled`)?.focus();
    }
    get('status').textContent = product.name + ', ' + productQuantity(product.id) + ' dalam pesanan.';
}

function startPrice(product, key = null) {
    pricing = {id: product.id, key};
    get('item-price-product').textContent = product.name;
    priceInput.value = ((cart.get(key)?.price ?? product.cents) / 100).toFixed(2);
    priceInput.setCustomValidity('');
    priceDialog.showModal();
    priceInput.select();
}

get('item-price-form').addEventListener('submit', event => {
    event.preventDefault();
    if (!pricing || pending || !priceInput.reportValidity()) return;
    const {id, key} = pricing;
    const product = productById(id);
    const previous = key ? cart.get(key) : null;
    const price = Math.round(Number(priceInput.value) * 100);
    if (!product?.variablePrice || (key && !previous)
        || (!previous && productQuantity(id) >= stockLimit(product))
        || !Number.isSafeInteger(price) || price < 1 || price > 9999999999) {
        priceDialog.close();
        render();
        return;
    }

    const nextKey = lineKey(id, price);
    if (key !== nextKey) {
        if (!previous && !cart.has(nextKey) && cart.size >= 20) {
            priceInput.setCustomValidity('Satu jualan boleh mengandungi sehingga 20 baris.');
            priceInput.reportValidity();
            return;
        }
        if (previous) cart.delete(key);
        cart.set(nextKey, {id, price, quantity:(cart.get(nextKey)?.quantity || 0) + (previous?.quantity ?? 1)});
    }
    priceDialog.close();
    render();
});
priceInput.addEventListener('input', () => priceInput.setCustomValidity(''));

function openCart(open) {
    get('cart').dataset.open = String(open);
    get('review').setAttribute('aria-expanded', String(open));
    if (open) get('cart-title').focus();
    else if (!get('review').disabled) get('review').focus();
}

function updatePayment() {
    const isCash = method === 'cash';
    get('cash-fields').hidden = !isCash;
    get('qr-flow').hidden = isCash;
    cash.disabled = get('exact').disabled = Boolean(pending);
    const queue = get('use-queue');
    if (queue) queue.disabled = Boolean(pending);
    get('change').textContent = money(Math.max(0, cashAmount() - total()));
    get('complete').textContent = saving ? 'Sedang menyimpan…' : pending ? 'Cuba hantar semula' : 'Sahkan bayaran';
    get('complete').disabled = saving || (!pending && isCash
        && (!cash.value || !cash.validity.valid || cashAmount() < total()));
    for (const option of document.querySelectorAll('[data-method]')) {
        option.disabled = Boolean(pending);
        option.setAttribute('aria-pressed', String(option.dataset.method === method));
    }
}

function startPayment() {
    if (!cart.size && !pending) return;
    method = pending?.method || 'cash';
    cash.value = pending?.cash_received == null ? '' : (pending.cash_received / 100).toFixed(2);
    const queue = get('use-queue');
    if (queue) queue.checked = pending?.use_queue ?? false;
    get('payment-total').textContent = money(total());
    notice('payment-notice', pending ? 'Semak status jualan dengan menghantar pesanan yang sama sekali lagi.' : '');
    updatePayment();
    payment.showModal();
}

async function refreshCatalog() {
    try {
        const response = await fetch(page.dataset.productsUrl, {headers:{Accept:'application/json'},cache:'no-store'});
        if (!response.ok) throw new Error();
        const next = (await response.json()).products;
        if (!Array.isArray(next)) throw new Error();
        products = next;
        if (!pending) {
            const allocated = new Map();
            for (const [key, row] of cart) {
                const product = productById(row.id);
                const used = allocated.get(row.id) || 0;
                if (!product || Boolean(product.variablePrice) !== (row.price !== null) || used >= stockLimit(product)) {
                    cart.delete(key);
                    continue;
                }
                row.quantity = Math.min(row.quantity, stockLimit(product) - used);
                allocated.set(row.id, used + row.quantity);
            }
        }
        render();
    } catch {
        notice('pos-notice', 'Senarai produk tidak dapat dikemas kini. Muat semula halaman jika perlu.');
    }
}

async function postSale() {
    if (saving || get('complete').disabled) return;
    if (!pending) {
        setPending({
            request_id: crypto.randomUUID(), method, expected_total: total(),
            use_queue: Boolean(get('use-queue')?.checked),
            cash_received: method === 'cash' ? cashAmount() : null,
            items: [...cart.values()].map(({id,quantity,price}) => ({
                product_id:id, quantity, ...(price === null ? {} : {unit_price:price}),
            })),
        });
    }
    saving = true;
    render();
    updatePayment();
    notice('payment-notice','');
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), 15000);
    try {
        const response = await fetch(page.dataset.saleUrl, {
            method:'POST', signal:controller.signal,
            headers:{Accept:'application/json','Content-Type':'application/json',
                'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},
            body:JSON.stringify(pending),
        });
        if ([401,403,419].includes(response.status)) {
            notice('payment-notice','Akses POS telah tamat. Log masuk semula untuk menyambung pesanan ini.');
            return;
        }
        if (response.status === 422) {
            const problem = await response.json();
            setPending(null);
            payment.close();
            notice('pos-notice', problem.message || 'Semak pesanan sebelum mencuba lagi.');
            await refreshCatalog();
            return;
        }
        if (!response.ok) throw new Error();
        const receipt = await response.json();
        if (!receipt.number || !receipt.receipt_url) throw new Error();
        for (const line of pending.items) {
            const product = products.find(p => p.id === line.product_id);
            if (product && product.available !== null) product.available = Math.max(0,product.available - line.quantity);
        }
        setPending(null);
        cart.clear();
        payment.close();
        render();
        openCart(false);
        notice('pos-notice','');
        get('receipt-number').textContent = receipt.number;
        get('receipt-link').href = receipt.receipt_url;
        notice('receipt-print-notice', '');
        done.showModal();
        void refreshCatalog();
    } catch {
        notice('payment-notice','Status jualan belum dapat disahkan. Cuba hantar semula pesanan yang sama.');
    } finally {
        clearTimeout(timer);
        saving = false;
        render();
        updatePayment();
    }
}

if (pending) {
    for (const item of pending.items) {
        const price = item.unit_price ?? null;
        cart.set(lineKey(item.product_id,price), {id:item.product_id, quantity:item.quantity, price});
    }
    notice('pos-notice','Ada jualan yang belum disahkan. Semak status jualan sebelum memulakan jualan baharu.');
}
get('search').addEventListener('input', renderCatalog);
get('products').addEventListener('click', changeQuantity);
get('items').addEventListener('click', event => {
    const edit = event.target.closest('[data-edit-price]');
    if (!edit) return changeQuantity(event);
    const key = edit.closest('[data-line]').dataset.line;
    const product = productById(cart.get(key)?.id);
    if (product?.variablePrice && !pending) startPrice(product, key);
});
get('review').addEventListener('click', () => openCart(true));
get('close-cart').addEventListener('click', () => openCart(false));
get('checkout').addEventListener('click', startPayment);
get('phone-pay').addEventListener('click', startPayment);
document.querySelector('.methods').addEventListener('click', event => {
    const option = event.target.closest('[data-method]');
    if (!option || pending) return;
    method = option.dataset.method;
    updatePayment();
});
cash.addEventListener('input', updatePayment);
get('exact').addEventListener('click', () => {
    cash.value = (total() / 100).toFixed(2);
    updatePayment();
});
get('complete').addEventListener('click', postSale);
get('print-receipt').addEventListener('click', printCompletedReceipt);
get('new-order').addEventListener('click', () => { done.close(); get('search').focus(); });
render();
