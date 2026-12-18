function setTheme(theme) {
    document.documentElement.dataset.theme = theme;
    paint();
}

const formattedPayment = (id, earliest, number) => modal('Record payment',
    `<label>Payment date<input id="paid-day" type="date" min="${earliest}" max="${S.today}" value="${S.today}" required></label>
    ${paymentFields('bank')}`, 'Record full payment', async () => {
        if (!validDialog()) return false;
        await saveRecord('payment', { id, paid_on: at('paid-day'), ...paymentInput() }, 'Payment recorded.');
        if (number) opendoc(number);
    });

function treasuryCategoryForm(expense) {
    const type = expense ? 'expense' : 'income';
    const accounts = S.treasuryAccounts.filter(account => account.type === type && account.code !== S.fridayCollectionAccount);
    modal(expense ? 'Add expense category' : 'Add income category', `
      <label>Category name<input id="treasury-category-name" maxlength="100" required></label>
      <label>Ledger account<select id="treasury-category-account" required>
        <option value="">Choose ledger account</option>
        ${accounts.map(account => `<option value="${esc(account.code)}">${esc(account.name)}</option>`).join('')}
      </select></label>`, 'Save category', () => validDialog() && saveRecord('treasury-category', {
        type, name: at('treasury-category-name'), account_code: at('treasury-category-account'),
    }, 'Category saved.'));
}

function treasuryForm(expense, fridayCollection = false, record = null) {
    const operation = expense ? 'expense' : 'receipt';
    const target = record ? {id: record.id, version: record.version} : {request_id: crypto.randomUUID()};
    const type = expense ? 'expense' : 'income';
    const groups = S.treasuryAccounts.filter(account => account.type === type
        && (!fridayCollection || account.code === S.fridayCollectionAccount));
    const legacyAccount = record && !record.category_id && groups.find(group => group.code === record.category);
    const legacyOption = legacyAccount
        ? `<option value="account:${esc(legacyAccount.code)}" selected>${esc(legacyAccount.name)}</option>` : '';
    const categories = groups.map(account => {
        const items = S.treasuryCategories.filter(item => item.account_code === account.code);
        if (!items.length) return '';
        return `<optgroup label="${esc(account.name)}">${items.map(item =>
            `<option value="${esc(item.id)}" ${Number(record?.category_id) === Number(item.id) ? 'selected' : ''}>${esc(item.name)}</option>`).join('')}</optgroup>`;
    }).join('');
    const party = record?.party ?? (fridayCollection ? 'Tabung Jumaat' : '');
    const purpose = record?.purpose ?? (fridayCollection ? 'Kutipan Jumaat' : '');
    const method = record?.method ?? 'cash';
    const cheque = method === 'cheque';
    const reference = record?.payment_reference ?? '';
    const paymentOptions = [
        ['cash', 'Cash'], ['bank', 'Bank transfer'], expense ? ['cheque', 'Cheque'] : ['qr', 'QR Code'],
    ].map(([value, label]) => `<option value="${value}" ${value === method ? 'selected' : ''}>${label}</option>`).join('');
    const title = record ? 'Edit transaction'
        : expense ? 'New payment voucher' : fridayCollection ? 'Record Friday collection' : 'Record income';
    const button = record ? 'Save changes' : expense ? 'Save voucher' : 'Save receipt';

    modal(title, `
      <label>${expense ? 'Payee or organisation' : 'Received from'}<input id="treasury-party" value="${esc(party)}" maxlength="160" required></label>
      <label>Category<select id="treasury-category" required>
        ${fridayCollection ? '' : '<option value="">Choose category</option>'}${legacyOption}${categories}
      </select></label>
      <label>Description (optional)<input id="treasury-purpose" value="${esc(purpose)}" maxlength="160"></label>
      <label>Payment date<input id="treasury-day" type="date" min="0001-01-01" max="${S.today}" value="${esc(record?.day ?? S.today)}" required></label>
      <label>Amount (RM)<input id="treasury-amount" type="number" inputmode="decimal" min="0.01" max="99999999.99" step="0.01" value="${esc(record?.amount ?? '')}" required></label>
      <label>Payment method<select id="treasury-method" data-bank-picker="treasury-bank">${paymentOptions}</select></label>
      ${bankAccountField('treasury-bank', method, record?.account)}
      <label ${cheque ? 'hidden' : ''}>Reference number (optional)<input id="treasury-reference" maxlength="120" value="${cheque ? '' : esc(reference)}" ${cheque ? 'disabled' : ''}></label>
      ${expense ? `<label ${cheque ? '' : 'hidden'}>Cheque number<input id="treasury-cheque" maxlength="120" value="${cheque ? esc(reference) : ''}" required ${cheque ? '' : 'disabled'}></label>`
        : `<label>Additional receipt details (optional)<textarea id="treasury-notes" maxlength="1200" rows="4">${esc(record?.notes ?? '')}</textarea></label>`}`,
    button, async () => {
        if (!validDialog()) return false;
        const method = at('treasury-method');
        const category = at('treasury-category');
        const result = await saveRecord(record ? 'treasury-edit' : operation, {
            ...target, party: at('treasury-party'), purpose: at('treasury-purpose'),
            day: at('treasury-day'), amount: at('treasury-amount'),
            ...(category.startsWith('account:') ? {category: category.slice(8)} : {category_id: Number(category)}),
            payment_reference: at(method === 'cheque' ? 'treasury-cheque' : 'treasury-reference'), method,
            account: method === 'cash' ? null : at('treasury-bank'),
            notes: expense ? null : at('treasury-notes'),
        }, record ? 'Transaction updated.' : expense ? 'Voucher saved.' : 'Receipt saved.');
        if (record) return;

        $('#dlg').close();
        if (result.url && (expense || !openReceipt(result.number))) location.assign(result.url);
        else if (expense) location.hash = 'expenses';
    });
}

async function openTreasuryChange(button, id, deleting) {
    setButtonBusy(button, true);
    try {
        const record = await requestWorkspace(workspaceUrl + '/treasury/' + encodeURIComponent(id));
        if (deleting) {
            modal('Delete transaction', `
                <p translate="no"><strong>${esc(record.number)}</strong> · ${esc(record.party)} · ${money(record.amount)}</p>
                <p>Delete this transaction from the list and statements?</p>`,
            'Delete', () => saveRecord('treasury-delete', {id: record.id, version: record.version}, 'Transaction deleted.'));
        } else {
            treasuryForm(!record.income, false, record);
        }
    } catch (error) {
        toast(error.message);
    } finally {
        setButtonBusy(button, false);
    }
}

function purchaseForm(fromLauncher = false) {
    const request_id = crypto.randomUUID();
    modal('New purchase', `<label>Supplier<input id="f1" list="purchase-suppliers" maxlength="160" autocomplete="off"></label>
        <datalist id="purchase-suppliers">${S.suppliers.map(supplier => `<option value="${esc(supplier.name)}">`).join('')}</datalist>
        <label>Reference number (optional)<input id="reference" maxlength="120"></label>
        <div class="pl"><b>Items (optional)</b><div id="pi">${prow()}</div><button type="button" class="btn alt sm" id="padd">+ Add item</button></div>
        <label>Category<select id="f4">${S.categories.map(c => `<option value="${esc(c)}" ${c === 'Other' ? 'selected' : ''}>${esc(c)}</option>`).join('')}</select></label>
        <label>Total amount (MYR)<input id="f2" type="number" min="0.01" step="0.01" placeholder="0.00"></label>
        <div class="fg"><label>Recurring commitment<select id="purchase-frequency">
          <option value="">None</option><option value="weekly">Weekly</option><option value="monthly">Monthly</option><option value="yearly">Yearly</option>
        </select></label><label id="next-due-label" hidden>Next due date<input id="purchase-next-due" type="date" min="${S.today}" disabled></label></div>`,
    'Add purchase', () => validDialog() && saveRecord('purchase', {
        supplier: at('f1'), reference: at('reference'), amount: at('f2'), category: at('f4'), request_id,
        frequency: at('purchase-frequency') || null, next_due: at('purchase-next-due') || null,
        items: [...document.querySelectorAll('#pi .pn')].map(i => i.value.trim()).filter(Boolean)
    }, 'Purchase added.'), { list: fromLauncher ? ['#purchases', 'View purchases'] : null });
    $('#purchase-frequency').onchange = () => {
        const enabled = !!at('purchase-frequency');
        $('#next-due-label').hidden = !enabled;
        $('#purchase-next-due').disabled = !enabled;
        $('#purchase-next-due').required = enabled;
        if (!enabled) $('#purchase-next-due').value = '';
    };
}

function purchaseCategoryForm() {
    modal('Add category', '<label>Category name<input id="category-name" maxlength="40" required></label>',
        'Save category', () => saveRecord('purchase-category', { name: at('category-name') }, 'Category saved.'));
}

function supplierForm() {
    modal('Add supplier', `<label>Supplier name<input id="supplier-name" maxlength="160" required></label>
        <label>Phone (optional)<input id="supplier-phone" type="tel" maxlength="40"></label>
        <label>Email (optional)<input id="supplier-email" type="email"></label>`,
        'Save supplier', () => saveRecord('supplier', {
            name: at('supplier-name'), phone: at('supplier-phone'), email: at('supplier-email')
        }, 'Supplier saved.'));
}

function customerForm() {
    modal('New customer', `<label>Name<input id="cn" maxlength="160"></label><label>Email<input id="ce" type="email"></label>
        <label>Contact number<input id="cp" type="tel"></label><label>Address<input id="ca"></label>
        <label>BRN (optional)<input id="cb"></label><label>TIN (optional)<input id="ct"></label>
        <div class="pl"><b>Avatar</b><div class="avrow"><span id="avp">${avitem(AVS[0])}</span>
        <select id="cav" aria-label="Avatar">${AVS.map(k => `<option value="${k}">${AVN[k]}</option>`).join('')}</select></div></div>`,
    'Add customer', () => saveRecord('customer', {
        name: at('cn'), email: at('ce'), phone: at('cp'), address: at('ca'),
        brn: at('cb'), tin: at('ct'), avatar: at('cav')
    }, 'Customer added.'));
}

function documentForm(kind, fromLauncher = false) {
    const quote = kind === 'quote';
    const requestId = crypto.randomUUID();
    const title = quote ? 'New quotation' : 'New invoice';
    modal(title, `<label>Customer<input id="document-customer" list="document-customers" maxlength="160" autocomplete="off" required></label>
      <datalist id="document-customers">${S.cust.map(c => `<option value="${esc(c[0])}">`).join('')}</datalist>
      ${customerPhoneField()}
      ${quote ? '' : `<div class="fg">
        <label>Invoice date<input id="invoice-day" type="date" max="${S.today}" value="${S.today}" required></label>
        <label>Due date (optional)<input id="invoice-due" type="date" min="${S.today}"></label>
      </div>`}
      <div id="document-lines">${documentLine(kind)}</div>
      <button type="button" class="btn alt sm" id="add-document-line">Add line</button>
      ${quote ? '' : discountFields()}
      ${totals(quote ? 'qt' : 'invoice-total')}`, quote ? 'Create quotation' : 'Issue invoice', async () => {
        if (!validDialog()) return false;
        const items = collectLines($('#document-lines'));
        const customer = at('document-customer');
        const customer_phone = at('document-phone');
        const result = quote
            ? await saveRecord('quote', { customer, customer_phone, request_id: requestId, items: items.map(({ product_id, ...line }) => ({id: product_id, ...line})) }, 'Quotation created.')
            : await requestWorkspace($('meta[name=invoice-url]').content, {
                request_id: requestId, customer, customer_phone, issued_on: at('invoice-day'),
                due_on: at('invoice-due') || null, items, ...discountInput()
            });
        if (!quote) {
            S.report = null;
            await loadWorkspace();
            toast('Invoice issued.');
        }
        S.filter = 'All';
        location.hash = document.documentElement.dataset.workspaceView === 'mobile' ? (quote ? '#quotations' : '#invoices') : '#orders';
        render();
        opendoc(result.number);
    }, { list: fromLauncher ? (quote ? ['#quotations', 'View quotations'] : ['#invoices', 'View invoices']) : null });

    let suggestedPhone = '';
    $('#document-customer').addEventListener('input', () => {
        const phone = $('#document-phone');
        if (phone.value !== suggestedPhone) return;
        suggestedPhone = findCustomer(at('document-customer'))?.[5] ?? '';
        phone.value = suggestedPhone;
    });
    const update = connectLines($('#document-lines'), $('#add-document-line'), kind,
        subtotal => updateTotals(quote ? '#qt' : '#invoice-total', subtotal, quote ? Number(S.tpl.q.sst) : 0));
    if (!quote) {
        $('#invoice-day').oninput = () => { $('#invoice-due').min = at('invoice-day'); };
        $('#discount-type').onchange = update;
        $('#discount-value').oninput = update;
    }
}

function convertQuotation(order) {
    $('#ddlg').close();
    const subtotal = order.items.reduce((sum, line) => sum + Math.round(line.price * 100) * line.quantity, 0);
    modal('Convert to invoice', `<p>${esc(order.number)} · ${esc(order.party)}</p>
      ${customerPhoneField(order.customer_phone ?? findCustomer(order.party)?.[5])}
      ${discountFields()}${totals('conversion-total')}`, 'Issue invoice', async () => {
        if (!validDialog()) return false;
        const result = await saveRecord('invoice', { id: order.id, customer_phone: at('document-phone'), ...discountInput() }, 'Invoice issued.');
        S.filter = 'All';
        render();
        opendoc(result.number);
    });
    const update = () => updateTotals('#conversion-total', subtotal, Number(S.tpl.i.sst));
    $('#discount-type').onchange = update;
    $('#discount-value').oninput = update;
    update();
}

function quickSaleForm() {
    if (!S.quickSaleCustom && !S.prod.some(productAvailable)) {
        toast('Add an in-stock product before recording a sale.');
        return;
    }
    const requestId = crypto.randomUUID();
    let totalCents = 0;
    modal('Quick Sale', `<div id="quick-lines">${documentLine('sale')}</div>
      <button type="button" class="btn alt sm" id="quick-add">${S.quickSaleCustom ? 'Add line' : 'Add product'}</button>
      <div class="row quick-sale-total"><b>Total</b><b id="quick-total">RM0.00</b></div>
      ${paymentFields('cash')}
      ${S.receiptQueueEnabled ? '<label class="chk"><input type="checkbox" id="quick-use-queue"> <span>Add queue number</span></label>' : ''}
      <details><summary>Customer (optional)</summary><label>Customer name<input id="quick-customer" maxlength="160"></label></details>`, 'Save sale', async () => {
        if (!validDialog()) return false;
        const items = collectLines($('#quick-lines')).map(({product_id, quantity, name, price}) =>
            product_id ? {product_id, quantity, ...(price === undefined ? {} : {unit_price:Math.round(Number(price) * 100)})}
                : {name, price, quantity});
        const result = await saveRecord('quick-sale', {
            request_id: requestId,
            customer: at('quick-customer') || null, items, expected_total: totalCents,
            use_queue: Boolean($('#quick-use-queue')?.checked), ...paymentInput()
        }, 'Sale saved.');
        $('#dlg').close();
        openReceipt(result.receipt_number);
    }, { fullScreen: true });
    connectLines($('#quick-lines'), $('#quick-add'), 'sale', sum => {
        totalCents = sum;
        $('#quick-total').textContent = money(sum / 100);
    });
}

function productForm(id) {
    const p = S.prod.find(row => row[6] === id);
    PIMG = p?.[4] || null;
    modal(p ? 'Edit product' : 'Add product', `<label>Name<input id="f1" maxlength="160" value="${esc(p?.[0])}"></label>
        <label>Price (MYR)<input id="f2" type="number" min="0.01" step="0.01" value="${p?.[1] ?? ''}"></label>
        <label class="chk"><input type="checkbox" id="track-product-stock" ${!p || productTracksStock(p) ? 'checked' : ''}> <span>Deduct stock when sold</span></label>
        <label>Stock<input id="f3" type="number" min="0" value="${p?.[2] ?? 10}"></label>
        <label class="chk"><input type="checkbox" id="pos-variable-price" ${p?.[8] ? 'checked' : ''}> <span>Allow price changes at checkout</span></label>
        <label>Description (optional)<input id="fd" value="${esc(p?.[5])}"></label>
        <div class="pl"><b>Product image</b><div class="avrow"><span id="pip" class="pip">${PIMG ? `<img src="${PIMG}" alt="">` : '🌱'}</span>
        <span><label class="btn alt up" style="display:inline-block;margin:0">Choose image<input class="vh" id="pimgIn" type="file" accept="image/*"></label>
        <button type="button" class="btn alt sm" id="pimgRm">Remove</button></span></div></div>`,
        p ? 'Save product' : 'Add product', async () => {
            await saveRecord('product', { id: p?.[6], name: at('f1'), price: at('f2'),
                stock: at('f3'), track_stock: $('#track-product-stock').checked,
                pos_variable_price: $('#pos-variable-price').checked, description: at('fd'), image: PIMG }, 'Product saved.');
            location.hash = '#products';
        });
}

function showNotifications() {
    const rows = [];
    if (S.notify.push) {
        rows.push(...S.buy.filter(row => row[6] === 'Pending').slice(0, 5).map(row =>
            `<li>${esc(row[1])} · ${money(row[5])} · ${t('Unpaid')}</li>`));
    }
    modal('Notifications', rows.length ? '<ul>' + rows.join('') + '</ul>' : '<p>You’re all caught up</p>', 'Done', () => {});
}

document.addEventListener('click', e => {
    const receipt = e.target.closest('a[data-receipt]');
    if (receipt && !e.ctrlKey && !e.metaKey && !e.shiftKey && !e.altKey && openReceipt(receipt.dataset.receipt)) {
        e.preventDefault();
        return;
    }
    const button = e.target.closest('button');
    if (!button) return;
    const d = button.dataset;
    if (d.close !== undefined) return $('#dlg').close();
    if (d.dclose !== undefined) return $('#ddlg').close();
    if (d.l) { setLang(d.l); return; }
    if (!workspaceReady || button.disabled) return;
    if (d.currentPeriod !== undefined) {
        const field = $('#transactions-filter input');
        field.value = S.today.slice(0, field.name === 'year' ? 4 : 7);
        applyStatementPeriod(field);
        return;
    }
    if (d.transactionTab) {
        const filters = transactionFilters();
        if (d.transactionTab !== filters.tab) {
            button.focus();
            location.hash = transactionHash({ ...filters, tab: d.transactionTab });
        }
        return;
    }
    if (d.formList) {
        $('#dlg').close();
        location.hash = d.formList;
        return;
    }
    if (d.sr) {
        const other = d.sr === 'rev' ? 'cost' : 'rev';
        if (!S.show[d.sr] || S.show[other]) { S.show[d.sr] = S.show[d.sr] ? 0 : 1; render(); }
        return;
    }
    if (d.r) { S.range = d.r; render(); return; }
    if (d.f) { S.filter = d.f; render(); return; }
    if (d.theme && THEMES[d.theme]) { setTheme(d.theme); render(); return; }
    if (d.tstyle) { S.tpl[S.pk].style = d.tstyle; render(); return; }
    if (d.tacc) { S.tpl[S.pk].accent = d.tacc; render(); return; }
    if (d.pk) { S.pk = d.pk; render(); return; }
    if (d.doc) return opendoc(d.doc);
    if (d.rv) { S.rp.v = d.rv; render(); return; }
    if (d.rk && d.rk !== S.rp.k) {
        const today = S.today;
        S.rp = { k: d.rk, v: { d: today, m: today.slice(0, 7), y: today.slice(0, 4) }[d.rk] };
        render();
        return;
    }
    if (d.logo) { LOGO = null; paint(); refreshPrev(); return; }
    if (d.removePaymentQr !== undefined) { S.paymentQrDraft = null; render(); return; }
    if (d.removeReceiptPrintLogo !== undefined) { S.receiptPrintLogoDraft = null; render(); return; }
    if (d.pay) {
        const purchase = S.buy.find(b => b[0] === d.pay)?.[7];
        if (purchase) formattedPayment(purchase.id, purchase.day);
        return;
    }
    if (d.invoicePay) {
        const order = S.txs.find(row => row[0] === d.invoicePay)?.[6];
        if (order) {
            $('#ddlg').close();
            formattedPayment(order.id, order.day, order.number);
        }
        return;
    }
    if (d.issue) {
        const order = S.txs.find(row => row[0] === d.issue)?.[6];
        if (order) convertQuotation(order);
        return;
    }
    if (d.commitmentRecord) {
        const commitment = S.commitments.find(row => row.id === Number(d.commitmentRecord));
        if (commitment) modal('Record recurring purchase',
            `<p>${esc(commitment.supplier)} · ${money(commitment.amount)} · ${displayDate(commitment.next_due)}</p>`,
            'Record purchase', () => saveRecord('commitment-record', { id: commitment.id, due: commitment.next_due }, 'Purchase recorded.'));
        return;
    }
    if (d.commitmentStop) return modal('Stop recurring commitment', '<p>Stop future occurrences of this commitment?</p>',
        'Stop commitment', () => saveRecord('commitment-stop', { id: Number(d.commitmentStop) }, 'Commitment stopped.'));
    if (d.product) return productForm(Number(d.product));
    if (d.treasuryEdit) return openTreasuryChange(button, d.treasuryEdit, false);
    if (d.treasuryDelete) return openTreasuryChange(button, d.treasuryDelete, true);
    switch (d.act) {
        case 'retry-transactions':
            S.transactions = null;
            return render();
        case 'print': return window.print();
        case 'buy': return purchaseForm(d.launcher !== undefined);
        case 'purchase-category': return purchaseCategoryForm();
        case 'supplier': return supplierForm();
        case 'cust': return customerForm();
        case 'income-category': return treasuryCategoryForm(false);
        case 'expense-category': return treasuryCategoryForm(true);
        case 'receipt': return treasuryForm(false);
        case 'expense': return treasuryForm(true);
        case 'friday-collection': return treasuryForm(false, true);
        case 'mobile-notifications': return showNotifications();
        case 'settings': return saveSettings();
    }
});

document.addEventListener('keydown', event => {
    const tab = event.target.closest('[data-transaction-tab]');
    if (!tab || !['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
    event.preventDefault();
    const target = event.key === 'Home' ? 'monthly' : event.key === 'End' ? 'yearly'
        : tab.dataset.transactionTab === 'monthly' ? 'yearly' : 'monthly';
    $('#transactions-' + target).click();
});

function applyStatementPeriod(field) {
    const list = $('.transaction-statement-list');
    const status = $('.transaction-statements [data-statement-status]');
    list.inert = !field.validity.valid;
    if (list.inert) {
        status.textContent = t(field.name === 'year' ? 'Enter a valid year.' : 'Choose a valid month.');
        return;
    }
    status.textContent = '';
    const filters = transactionFilters();
    if (field.value === filters[field.name]) return;
    filters[field.name] = field.value;
    if (field.name === 'month') filters.page = 1;
    history.replaceState(history.state, '', transactionHash(filters));
    render();
}

document.addEventListener('submit', event => {
    if (event.target.id !== 'transactions-filter') return;
    event.preventDefault();
    applyStatementPeriod(event.target.querySelector('input'));
});

document.addEventListener('input', event => {
    if (event.target.matches('#transactions-filter input')) return applyStatementPeriod(event.target);
    if (!event.target.matches('[data-transaction-search]')) return;
    const term = event.target.value.trim().toLowerCase();
    let visible = false;
    for (const row of document.querySelectorAll('#view [data-transaction-row], #view [data-receipt-row]')) {
        const search = row.dataset.transactionRow ?? row.dataset.receiptRow;
        row.hidden = !search.includes(term);
        visible ||= !row.hidden;
    }
    $('#transaction-empty').hidden = visible;
});

document.addEventListener('change', e => {
    const field = e.target;
    if (field.matches('#transactions-filter input')) return applyStatementPeriod(field);
    if (field.dataset.bankPicker) {
        const select = document.getElementById(field.dataset.bankPicker);
        select.disabled = field.value === 'cash';
        select.closest('label').hidden = select.disabled;
    }
    if (field.id === 'treasury-method' && $('#treasury-cheque')) {
        const cheque = field.value === 'cheque';
        const number = $('#treasury-cheque'), reference = $('#treasury-reference');
        number.disabled = !cheque;
        number.closest('label').hidden = !cheque;
        reference.disabled = cheque;
        reference.closest('label').hidden = cheque;
    }
    if (field.id === 'report-date' && field.value && field.validity.valid) {
        S.rp.v = field.value;
        render();
        return;
    }
    if (field.id === 'default-language') S.settingsLanguage = field.value;
    if (field.id === 'receipt-paper-width') S.receiptPaperWidthDraft = field.value;
    if (field.dataset.n) S.notify[field.dataset.n] = field.checked;
    if (field.dataset.tp && field.type === 'checkbox') {
        S.tpl[S.pk][field.dataset.tp] = field.checked;
        refreshPrev();
    }
    if (field.id === 'logoIn') setLogo(field.files[0]);
    if (field.id === 'payment-qr-file') setSettingsImage(field, 'paymentQrDraft');
    if (field.id === 'receipt-print-logo-file') setSettingsImage(field, 'receiptPrintLogoDraft');
    if (field.id === 'pimgIn') setPImg(field.files[0]);
    if (field.id === 'budgetIn' && field.value !== '' && field.validity.valid) S.budget = Number(field.value);
});

function setMenuOpen(open) {
    const side = $('#side');
    side.classList.toggle('open', open);
    $('#menu').setAttribute('aria-expanded', String(open));
    if (open) (side.querySelector('a[aria-current]') ?? side.querySelector('a'))?.focus();
}
$('#menu').onclick = () => setMenuOpen(true);
$('#scrim').onclick = () => setMenuOpen(false);
document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && $('#side').classList.contains('open') && !document.querySelector('dialog[open]')) {
        setMenuOpen(false);
        $('#menu').focus();
    }
});
$('#bell').onclick = () => { if (workspaceReady) showNotifications(); };

window.addEventListener('hashchange', () => {
    selectLinkedAnnualReport();
    render();
    if (document.documentElement.dataset.workspaceView === 'mobile') window.scrollTo(0, 0);
});

async function startWorkspace() {
    workspaceReady = false;
    $('#view').innerHTML = `<p class="workspace-loading" role="status">${t('Loading the workspace…')}</p>`;
    try {
        await loadWorkspace(true);
        selectLinkedAnnualReport();
        workspaceReady = true;
        render();
    } catch (error) {
        workspaceReady = false;
        $('#view').innerHTML = `<p role="alert">${esc(error.message)}</p><button class="btn" id="retry-workspace">Retry</button>`;
        $('#retry-workspace').onclick = startWorkspace;
        tr($('#view'));
    }
}
startWorkspace();
