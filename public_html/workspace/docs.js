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

function receiptSettings() {
    const logo = S.receiptPrintLogoDraft;
    return `<section class="panel" style="margin-top:20px"><h2>Receipt settings</h2>
      <label>Receipt paper size<select id="receipt-paper-width"><option value="80" ${S.receiptPaperWidthDraft === '80' ? 'selected' : ''}>80 mm</option><option value="58" ${S.receiptPaperWidthDraft === '58' ? 'selected' : ''}>58 mm</option></select></label>
      <h3>Receipt print logo</h3>
      <p class="sub">Used only when printing receipts. Upload a PNG or JPEG up to 256 KB.</p>
      ${logo ? `<div class="payment-qr"><img src="${esc(logo)}" alt="Receipt print logo"></div>` : '<p class="sub">Using your regular logo for printing.</p>'}
      <label>Upload receipt print logo<input id="receipt-print-logo-file" type="file" accept="image/png,image/jpeg"></label>
      ${logo ? '<button type="button" class="btn alt" data-remove-receipt-print-logo>Use regular logo</button>' : ''}</section>`;
}

function setSettingsImage(field, setting) {
    const file = field.files[0];
    if (!file) return;
    if (!['image/png', 'image/jpeg'].includes(file.type) || file.size > 256 * 1024) {
        field.value = '';
        return toast('Choose a PNG or JPEG image up to 256 KB.');
    }
    const reader = new FileReader();
    reader.onerror = () => toast('The receipt print logo could not be read.');
    reader.onload = async () => {
        const image = new Image();
        image.src = reader.result;
        try {
            await image.decode();
            if (image.naturalWidth > 4096 || image.naturalHeight > 4096) throw new Error();
        } catch {
            if (field.files[0] === file) field.value = '';
            return toast('Upload a valid PNG or JPEG receipt print logo up to 4096 pixels wide and tall.');
        }
        if (field.isConnected && field.files[0] === file) {
            S[setting] = reader.result;
            render();
        }
    };
    reader.readAsDataURL(file);
}

function setDocs() {
    const input = (key, label, placeholder = '') => `<label>${label}<input data-co="${key}" value="${esc(S.co[key])}" maxlength="400" placeholder="${esc(placeholder)}"></label>`;
    return `<section class="panel" style="margin-top:20px"><h2>Mosque details</h2>
      <p class="sub">Shown on receipts and payment vouchers.</p><div class="fg">
      ${input('name', 'Mosque or surau name', 'e.g. Masjid Al-Hidayah')}
      ${input('reg', 'Registration number (optional)')}${input('phone', 'Phone')}${input('email', 'Email')}${input('web', 'Website')}
      <label style="grid-column:1/-1">Address<textarea data-co="addr" rows="2" maxlength="400">${esc(S.co.addr)}</textarea></label>
      </div></section>${receiptSettings()}`;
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
    const safeNumber = esc(receipt.number);
    const logo = esc(I('mosque'));
    const detail = (label, value) => `<div><dt>${label}</dt><dd>${esc(value)}</dd></div>`;
    const total = (label, value, extra = '') => `<div class="receipt-line-total ${extra}"><span>${label}</span><span>${money(value)}</span></div>`;
    const details = `${detail('Received from', receipt.customer)}
        ${detail('Payment date', displayDate(receipt.day))}${detail('Payment method', receipt.method === 'Bank' ? 'Bank transfer' : receipt.method)}
        ${receipt.account ? detail('Account', receipt.account) : ''}${receipt.reference ? detail('Payment reference', receipt.reference) : ''}`;
    const notes = receipt.notes ? `<p class="receipt-detail-text">${esc(receipt.notes)}</p>` : '';
    const purpose = receipt.purpose ? `<p>${esc(receipt.purpose)}</p>` : '';
    const companyAddress = S.co.addr ? `<p class="receipt-detail-text">${esc(S.co.addr)}</p>` : '';
    const items = lines.length ? `<div class="receipt-lines">${lines.map(([name, quantity, price, amount, description]) =>
        `<div class="receipt-item"><strong>${esc(name)}</strong>${description ? `<p>${esc(description)}</p>` : ''}
          <div class="receipt-line-total"><span>${quantity} × ${money(price)}</span><span>${money(amount)}</span></div></div>`).join('')}</div>` : '';
    const adjustments = `${order?.discount ? total('Discount', order.discount) : ''}${order?.tax ? total('SST', order.tax) : ''}`;
    dialog.innerHTML = `<div class="ph no-print"><b>${safeNumber}</b><span class="receipt-actions">
      <button class="btn" data-document-print="${safeNumber}" data-output-source="receipt-landscape">Print landscape (A4)</button>
      <button class="btn alt" data-document-download="${safeNumber}" data-output-source="receipt-landscape">Landscape PDF (A4)</button>
      <button class="btn alt" data-receipt-download="${safeNumber}" data-output-source="receipt-roll">Download PNG</button>
      <button class="btn alt" data-receipt-print="${safeNumber}" data-output-source="receipt-roll" data-print-logo="${esc(S.receiptPrintLogo)}" data-paper-width="${esc(S.receiptPaperWidth)}">Print thermal receipt</button>
      <button class="btn alt" data-dclose>Close</button></span></div>
      <article class="book-invoice receipt-landscape" id="receipt-landscape">
        <div class="receipt-bismillah">Bismillahirrahmanirrahim</div>
        <header class="receipt-wide-header">
          <div class="receipt-wide-brand"><img src="${logo}" alt="" width="64" height="64"><div><h2>${esc(S.co.name)}</h2>
            ${companyAddress}${S.co.phone ? `<p>${esc(S.co.phone)}</p>` : ''}</div></div>
          <div><strong>Payment receipt</strong><div>${safeNumber}</div></div>
        </header>
        <div class="receipt-wide-body"><dl class="receipt-wide-meta">${details}</dl>
          <section class="receipt-wide-details">
            <h3>Receipt details</h3>${purpose}${items}${notes}${adjustments}
            <p class="receipt-wide-total"><span>Amount received</span><strong>${money(receipt.amount)}</strong></p>
          </section></div>
        <footer class="receipt-wide-footer">Jazakumullahu khairan. Semoga Allah menerima sedekah dan amal kebaikan kita.</footer>
      </article>
      <article class="thermal-receipt" id="receipt-roll" hidden>
        <header class="receipt-heading"><img class="receipt-logo" src="${logo}" alt=""><h2>${esc(S.co.name)}</h2>
          ${companyAddress}<p>Payment receipt</p><strong>${safeNumber}</strong></header>
        <dl>${details}${receipt.purpose ? detail('Description', receipt.purpose) : ''}</dl>
        ${items}${notes}
        <div class="receipt-totals">${adjustments}${total('Amount received', receipt.amount, 'receipt-grand-total')}</div>
        <p class="receipt-roll-footer">Jazakumullahu khairan. Semoga Allah menerima sedekah kita.</p>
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

