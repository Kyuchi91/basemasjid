/* docs.js — Company info + invoice/quotation templates: document HTML, settings forms, preview, print, logo upload. */

function dlines(x) {
    const order = x[6];
    if (!order) return [['Goods and services', 1, 0, 0, '']];
    return order.items.map(line => [line.name, line.quantity, line.price, r2(line.price * line.quantity), line.description]);
}

function documentTable(lines) {
    return `<table class="dtb"><tr class="th"><th>Product</th><th>Quantity</th><th>Unit Price (RM)</th><th>Amount (RM)</th></tr>
      ${lines.map(([name, quantity, price, amount, description]) => `<tr><td><b>${esc(name)}</b>${description ? `<div class="ds">${esc(description)}</div>` : ''}</td>
      <td>${quantity}</td><td>${fx(price)}</td><td>${fx(amount)}</td></tr>`).join('')}</table>`;
}

function docHTML(kind, x, paymentQr = S.paymentQr) {
    const c = S.co, p = S.tpl[kind], q = kind === 'q', cu = findCustomer(x[1]) || [];
    const order = x[6], L = dlines(x), sx = order?.tax || 0, gt = x[3], disc = order?.discount || 0, sub = r2(gt - sx + disc);
    const phone = order?.customer_phone ?? cu[5];
    const qr = !q && paymentQr
        ? `<div class="payment-qr"><b>${x[4] === 'Paid' ? 'Payment QR code' : 'Scan to pay'}</b><img src="${esc(paymentQr)}" alt="Payment QR code"></div>` : '';
    const adj = r2(sub - L.reduce((total, line) => total + line[3], 0));
    const paid = !q && x[4] === 'Paid' ? gt : 0, bal = r2(gt - paid);
    const d0 = new Date((order?.day || S.today) + 'T12:00:00');
    const dd = new Date((order?.due || order?.day || S.today) + 'T12:00:00');
    const mn = m => LANG == 'ms' ? MSM[MN[m]] : MN[m], fm = d => `${d.getDate()} ${mn(d.getMonth())} ${d.getFullYear()}`, no = esc(order?.number || (q ? 'QUO-00000' : 'INV-00000')), dc = lum(p.accent) > .62 ? '#111' : '#fff', br = v => esc(v).replace(/\n/g, '<br>'), terms = String(p.terms || '').split('\n').filter(z => z.trim());
    return `<div class="doc ${p.style}" style="--da:${p.accent};--dc:${dc}"><div class="dh"><div class="br">${p.logo ? `<img src="${I('castle')}" alt="">` : ''}<div><div class="bn">${esc(c.name)}</div>${c.tag ? `<div class="tg">${esc(c.tag)}</div>` : ''}</div></div><div class="dr"><div class="dt">${q ? 'QUOTATION' : 'INVOICE'}</div><div class="dm"><div class="cn">${esc(c.name)}</div>${c.reg ? `<div><span class="k kc">BRN</span> ${esc(c.reg)}</div>` : ''}<div>${br(c.addr)}</div>${c.phone ? `<div><span class="k kc">Phone</span> ${esc(c.phone)}</div>` : ''}${c.email ? `<div><span class="k kc">Email</span> ${esc(c.email)}</div>` : ''}${c.web ? `<div><span class="k kc">Website</span> ${esc(c.web)}</div>` : ''}${c.tin ? `<div style="margin-top:6px"><span class="k kc">TIN</span> ${esc(c.tin)}</div>` : ''}${c.sst ? `<div><span class="k kc">SST</span> ${esc(c.sst)}</div>` : ''}</div></div></div>
<div class="mid"><div class="bl"><span class="lb">Bill to</span><b>${esc(x[1])}</b><div class="dm">${cu[6] ? br(cu[6]) + '<br>' : ''}${cu[7] ? `<span class="k kc">BRN</span> ${esc(cu[7])}<br>` : ''}${cu[8] ? `<span class="k kc">TIN</span> ${esc(cu[8])}<br>` : ''}${cu[1] && cu[1] != '—' ? esc(cu[1]) + '<br>' : ''}${phone ? `<span class="k kc">Phone</span> ${esc(phone)}` : ''}</div></div>
<div class="mt"><span class="k">${q ? 'Quotation Number' : 'Invoice Number'}</span><span>${no}</span><span class="k">${q ? 'Quotation Date' : 'Invoice Date'}</span><span>${fm(d0)}</span><span class="k">${q ? 'Valid Until' : 'Due Date'}</span><span>${order && !order.due ? '—' : fm(dd)}</span>${!q && order?.quote ? `<span class="k">Quotation Ref</span><span>QUO-${String(order.quote).padStart(5, '0')}</span>` : ''}<div class="hl"><span>${q ? 'Grand Total (MYR)' : 'Amount Due (MYR)'}</span><span>${money(q ? gt : bal)}</span></div></div></div>
${documentTable(L)}
<div class="tots"><div><span class="k">Subtotal</span><span>${money(sub)}</span></div>${adj ? `<div><span class="k">Adjustment</span><span>${money(adj)}</span></div>` : ''}${p.disc || disc ? `<div><span class="k">Discount</span><span>${money(disc)}</span></div>` : ''}<div><span class="k">SST</span><span>${sx ? money(sx) : 'Not applicable'}</span></div><div class="gt"><span>Grand Total (MYR)</span><span>${money(gt)}</span></div>${q ? '' : `<div><span class="k">Amount Paid</span><span>${money(paid)}</span></div><div class="bd"><span>BALANCE DUE (MYR)</span><span>${money(bal)}</span></div>`}</div>
<div class="ft${qr ? ' with-payment-qr' : ''}"><div><div class="k2">${q ? 'Notes / Terms' : 'Payment Terms'}</div><ul>${terms.map(l => `<li>${esc(l.replace('{no}', no))}</li>`).join('')}</ul>${p.bank && c.bank ? `<div class="pa"><div class="k2 kc">Payment Account</div>${esc(c.bank)} – ${esc(c.accn)}<br><span class="kc">Account no.</span> ${esc(c.acc)}</div>` : ''}${p.myi ? `<div class="my"><span class="kc">MyInvois</span> <span class="ul"></span></div>` : ''}${p.comp ? `<div class="cg">This is a computer-generated document.</div>` : ''}</div>${qr}</div>
<div class="fe">${[c.email, c.web].filter(Boolean).map(esc).join(' | ')}</div></div>`;
}

function paymentQrSettings() {
    const qr = S.paymentQrDraft;
    return `<section class="panel" style="margin-top:20px"><h2>Payment QR code</h2>
      <p class="sub">Upload a PNG or JPEG up to 256 KB to show on invoices.</p>
      ${qr ? `<div class="payment-qr"><img src="${esc(qr)}" alt="Payment QR code"></div>` : ''}
      <label>Upload payment QR code<input id="payment-qr-file" type="file" accept="image/png,image/jpeg"></label>
      ${qr ? '<button type="button" class="btn alt" data-remove-payment-qr>Remove QR code</button>' : ''}</section>`;
}

function receiptSettings() {
    const logo = S.receiptPrintLogoDraft;
    return `<section class="panel" style="margin-top:20px"><h2>Receipt settings</h2>
      <label>Receipt paper size<select id="receipt-paper-width"><option value="80" ${S.receiptPaperWidthDraft === '80' ? 'selected' : ''}>80 mm</option><option value="58" ${S.receiptPaperWidthDraft === '58' ? 'selected' : ''}>58 mm</option></select></label>
      <label class="chk"><input type="checkbox" id="receipt-queue-enabled" ${S.receiptQueueEnabledDraft ? 'checked' : ''}> <span>Offer queue numbers at checkout</span></label>
      <h3>Receipt print logo</h3>
      <p class="sub">Used only when printing receipts. Upload a PNG or JPEG up to 256 KB.</p>
      ${logo ? `<div class="payment-qr"><img src="${esc(logo)}" alt="Receipt print logo"></div>` : '<p class="sub">Using your regular logo for printing.</p>'}
      <label>Upload receipt print logo<input id="receipt-print-logo-file" type="file" accept="image/png,image/jpeg"></label>
      ${logo ? '<button type="button" class="btn alt" data-remove-receipt-print-logo>Use regular logo</button>' : ''}</section>`;
}

function setSettingsImage(field, setting) {
    const qr = setting === 'paymentQrDraft';
    const file = field.files[0];
    if (!file) return;
    if (!['image/png', 'image/jpeg'].includes(file.type) || file.size > 256 * 1024) {
        field.value = '';
        return toast('Choose a PNG or JPEG image up to 256 KB.');
    }
    const reader = new FileReader();
    reader.onerror = () => toast(qr ? 'The payment QR image could not be read.' : 'The receipt print logo could not be read.');
    reader.onload = async () => {
        const image = new Image();
        image.src = reader.result;
        try {
            await image.decode();
            if (image.naturalWidth > 4096 || image.naturalHeight > 4096) throw new Error();
        } catch {
            if (field.files[0] === file) field.value = '';
            return toast(qr ? 'Upload a valid PNG or JPEG payment QR image up to 4096 pixels wide and tall.'
                : 'Upload a valid PNG or JPEG receipt print logo up to 4096 pixels wide and tall.');
        }
        if (field.isConnected && field.files[0] === file) {
            S[setting] = reader.result;
            render();
        }
    };
    reader.readAsDataURL(file);
}

function setDocs() {
    const c = S.co, k = S.pk, p = S.tpl[k], q = k == 'q', f = (key, l, ph, w) => `<label${w ? ' style="grid-column:1/-1"' : ''}>${l}${key == 'addr' ? `<textarea data-co="addr" rows="2" placeholder="${ph}">${esc(c.addr)}</textarea>` : `<input data-co="${key}" value="${esc(c[key])}" placeholder="${ph}">`}</label>`, tg = (key, l) => `<div class="row"><span>${l}</span><input type="checkbox" data-tp="${key}" ${p[key] ? 'checked' : ''}></div>`;
    return `<section class="panel" style="margin-top:20px"><h2 style="margin-bottom:8px">Company information</h2><p class="sub" style="margin-bottom:12px">Shown on your quotations and invoices.</p><div class="fg">${f('name', 'Company name', 'e.g. Base Admin Sdn Bhd')}${f('tag', 'Tagline', 'e.g. Bonsai & Garden Supplies')}${f('reg', 'Business registration no. (BRN)', 'e.g. 202401012345 (1234567-A)')}${f('tin', 'Tax Identification Number (TIN)', '')}${f('sst', 'SST registration / status', '')}${f('web', 'Website', 'e.g. base.com')}${f('addr', 'Address', 'Street, postcode, city', 1)}${f('phone', 'Phone', 'e.g. 05-123 4567')}${f('email', 'Email', 'e.g. hello@base.com')}${f('bank', 'Bank name', 'e.g. Maybank')}${f('acc', 'Account number', '')}${f('accn', 'Account name', '')}</div></section>
${paymentQrSettings()}
${receiptSettings()}
<section class="panel" style="margin-top:20px"><div class="ph"><h2>Invoice & quotation template</h2><div class="seg"><button data-pk="q" class="${q ? 'on' : ''}">Quotation</button><button data-pk="i" class="${q ? '' : 'on'}">Invoice</button></div></div><p class="sub" style="margin-bottom:12px">Choose a layout, colour and what to show on your documents.</p>
<div class="tstyles">${[['band', 'Band'], ['line', 'Line'], ['banner', 'Banner']].map(z => `<button type="button" class="btn alt${p.style == z[0] ? ' on' : ''}" data-tstyle="${z[0]}" aria-pressed="${p.style == z[0]}">${z[1]}</button>`).join('')}</div>
<div class="row"><span>Colour</span><span class="tacc">${['#f5a30b', '#1b3556', '#d0603f', '#2f8f5b', '#7a5fd0'].map(a => `<button type="button" class="sw" style="background:${a}" data-tacc="${a}" aria-label="${a}" aria-pressed="${p.accent == a}"></button>`).join('')}</span></div>
${tg('logo', 'Show logo')}${tg('bank', 'Show payment account')}${tg('disc', 'Show discount line')}${tg('myi', 'Show MyInvois line')}${tg('comp', 'Show computer-generated line')}
<div class="fg" style="margin-top:12px"><label>${q ? 'Valid for (days)' : 'Payment due in (days)'}<input type="number" min="0" data-tp="days" value="${+p.days || 0}"></label><label>SST rate (%)<input type="number" min="0" max="100" step="0.5" data-tp="sst" value="${+p.sst || 0}"></label></div><p class="sub" style="font-size:12px;margin-bottom:6px">Added on top of the order amount. Leave 0 if not applicable.</p>
<label style="margin-top:8px">${q ? 'Notes / Terms' : 'Payment terms'}<textarea data-tp="terms" rows="3">${esc(p.terms)}</textarea></label><p class="sub" style="font-size:12px">One point per line. Use {no} for the document number.</p></section>
<section class="panel" style="margin-top:20px"><div class="ph"><h2>Preview</h2></div><div id="dprev">${docHTML(k, previewOrder(k), S.paymentQrDraft)}</div></section>`;
}

function previewOrder(kind) {
    return S.txs.find(row => row[6].kind === (kind === 'q' ? 'quotation' : 'invoice'))
        || ['', 'Customer', '', 0, 'Pending'];
}

function refreshPrev() { const p = document.getElementById('dprev'); if (p) {
    p.innerHTML = docHTML(S.pk, previewOrder(S.pk), S.paymentQrDraft);
    tr(p);
} }

function receiptLink(number, url, label = number, className = '') {
    return `<a class="${className}" href="${esc(url)}" data-receipt="${esc(number)}" aria-haspopup="dialog">${esc(label)}</a>`;
}

function openReceipt(number) {
    const receipt = S.receipts.find(row => row.number === number);
    if (!receipt) return false;
    const row = S.txs.find(order => order[0] === receipt.document);
    const lines = row ? dlines(row) : [];
    const order = row?.[6];
    const dialog = $('#ddlg');
    const detail = (label, value) => `<div><dt>${label}</dt><dd>${esc(value)}</dd></div>`;
    const total = (label, value, extra = '') => `<div class="receipt-line-total ${extra}"><span>${label}</span><span>${money(value)}</span></div>`;
    dialog.innerHTML = `<div class="ph no-print"><b>${esc(receipt.number)}</b><span class="receipt-actions">
      <button class="btn" data-receipt-download="${esc(receipt.number)}">Download PNG</button>
      <button class="btn alt" data-receipt-print="${esc(receipt.number)}" data-print-logo="${esc(S.receiptPrintLogo)}" data-paper-width="${esc(S.receiptPaperWidth)}">Print receipt</button> <button class="btn alt" data-dclose>Close</button></span></div>
      <article class="thermal-receipt">
        <header class="receipt-heading"><img class="receipt-logo" src="${esc(I('castle'))}" alt=""><h2>${esc(S.co.name)}</h2>
          ${S.co.addr ? `<p>${esc(S.co.addr).replace(/\n/g, '<br>')}</p>` : ''}
          <p>Customer receipt</p><strong>${esc(receipt.number)}</strong></header>
        ${receipt.queue_number == null ? '' : `<p class="receipt-queue">${t('Queue number')} <strong>${esc(receipt.queue_number)}</strong></p>`}
        <dl>
          ${detail('Received from', receipt.customer)}
          ${detail('Transaction', receipt.document)}
          ${detail('Payment date', displayDate(receipt.day))}
          ${detail('Payment method', receipt.method)}
          ${receipt.reference ? detail('Payment reference', receipt.reference) : ''}
        </dl>
        ${lines.length ? `<div class="receipt-lines">${lines.map(([name, quantity, price, amount, description]) =>
            `<div class="receipt-item"><strong>${esc(name)}</strong>${description ? `<p>${esc(description)}</p>` : ''}
              <div class="receipt-line-total"><span>${quantity} × ${money(price)}</span><span>${money(amount)}</span></div></div>`).join('')}</div>` : ''}
        <div class="receipt-totals">
          ${order?.discount ? total('Discount', order.discount) : ''}
          ${order?.tax ? total('SST', order.tax) : ''}
          ${total('Amount received', receipt.amount, 'receipt-grand-total')}
        </div>
      </article>`;
    tr(dialog);
    if (!dialog.open) dialog.showModal();
    return true;
}

function opendoc(id) {
    const x = S.txs.find(z => z[0] == id);
    if (!x)
        return;
    const order = x[6], quotation = order.kind === 'quotation', d = $('#ddlg');
    const filename = esc(id + '-' + order.day);
    d.innerHTML = `<div class="ph no-print"><b>${quotation ? 'Quotation' : 'Invoice'}</b><span>
        ${quotation ? (order.invoice_number ? `<button class="btn" data-doc="${esc(order.invoice_number)}">View invoice</button>` : `<button class="btn" data-issue="${esc(id)}">Convert to invoice</button>`)
        : (!order.paid ? `<button class="btn" data-invoice-pay="${esc(id)}">Record payment</button>` : '')}
        ${!quotation && order.quote ? `<button class="btn alt" data-doc="QUO-${String(order.quote).padStart(5, '0')}">View quotation</button>` : ''}
        ${order.receipt_url ? receiptLink(order.receipt_number, order.receipt_url, t('Customer receipt') + ' ' + order.receipt_number, 'btn alt') : ''}
        <button class="btn" data-document-download="${filename}">Download PDF (A4)</button>
        <button class="btn alt" data-document-print="${filename}">Print (A4)</button> <button class="btn alt" data-dclose>Close</button></span></div>${docHTML(quotation ? 'q' : 'i', x)}`;
    tr(d);
    if (!d.open)
        d.showModal();
}

document.addEventListener('input', e => { const g = e.target; if (g.dataset.co !== undefined) {
    S.co[g.dataset.co] = g.value;
    refreshPrev();
}
else if (g.dataset.tp && g.type != 'checkbox') {
    S.tpl[S.pk][g.dataset.tp] = g.type == 'number' ? (+g.value || 0) : g.value;
    refreshPrev();
} });

function setLogo(f) {
    if (!f)
        return;
    if (!/^image\//.test(f.type))
        return toast('Please choose an image file');
    const r = new FileReader();
    r.onload = () => { const im = new Image(); im.onload = () => { const k = Math.min(1, 160 / Math.max(im.width, im.height)), c = document.createElement('canvas'); c.width = Math.max(1, Math.round(im.width * k)); c.height = Math.max(1, Math.round(im.height * k)); c.getContext('2d').drawImage(im, 0, 0, c.width, c.height); LOGO = c.toDataURL('image/png');  paint(); toast('Logo updated'); }; im.onerror = () => toast('Please choose an image file'); im.src = r.result; };
    r.readAsDataURL(f);
}

