/* views.js — Pages and rendering: tables, the page views object V, charts, reports UI, render(), responsive table cards. */

const chip = s => `<span class="chip ${s == 'Paid' ? '' : 'warn'}">${s == 'Paid' ? '<i class="m" data-m="checkmark"></i>' : '<img data-i="clock" alt="">'} ${s}</span>`;

const kpi = (e, l, v, d) => `<div class="panel kpi"><img class="e" data-i="${e}" alt=""><div><small>${l}</small><strong>${v}</strong></div>${d ? `<span class="chip up">${d}</span>` : ''}</div>`;

const txTable = l => l.length ? `<div class="tw"><table><tr><th>Transaction</th><th>Customer</th><th>Date</th><th>Amount</th><th>Status</th><th></th></tr>${l.map(t => `<tr data-s="${esc(t.slice(0, 6).join(' ').toLowerCase())}"><td><a href="#orders">${esc(t[0])}</a></td><td><div class="n who">${avh(t[1])}<span>${esc(t[1])}${t[5] ? `<br><small class="sub">${esc(t[5])}</small>` : ''}</span></div></td><td>${esc(t[2])}</td><td>${money(t[3])}</td><td>${chip(t[6].kind === 'quotation' ? (t[6].invoice_number ? 'Converted' : 'Quotation') : t[4] === 'Paid' ? 'Paid' : 'Unpaid')}</td><td>${t[6].kind === 'sale' ? `${receiptLink(t[6].receipt_number, t[6].receipt_url)}` : `<button class="btn alt sm" data-doc="${esc(t[0])}">View</button>`}</td></tr>`).join('')}</table></div>` : '<div class="empty">No transactions yet. Create a quotation to get started.</div>';

const ddHTML = (it, cur, at) => `<div class="dd"><button type="button" class="rs ddb" id="ddb" title="Period" aria-haspopup="listbox" aria-expanded="false"><span>${(it.find(x => x[0] == cur) || [])[1]}</span><span aria-hidden="true">▾</span></button><ul class="ddl" id="ddl" role="listbox" hidden>${it.map(x => `<li role="presentation"><button type="button" role="option" ${at}="${x[0]}" aria-selected="${x[0] == cur}">${x[1]}</button></li>`).join('')}</ul></div>`;

const sr = (label, value, cls = '') => `<tr class="${cls}"><td>${esc(label)}</td><td>${typeof value === 'number' ? money(value) : '—'}</td></tr>`;

function rctl() {
    const p = S.rp, annual = p.k === 'y', daily = p.k === 'd';
    const choices = annual ? [...new Set(periods().map(m => m.slice(0, 4)))].map(y => [y, y]) : periods().map(m => [m, monthLabel(m)]);
    return `<div class="toolbar no-print"><h1>Reports</h1>
        <div class="seg" role="group" aria-label="Report period" style="margin-left:auto">
        ${Object.entries({ d: 'Daily', m: 'Monthly', y: 'Yearly' }).map(([key, label]) =>
            `<button data-rk="${key}" class="${p.k === key ? 'on' : ''}" aria-pressed="${p.k === key}">${label}</button>`).join('')}</div>
        ${daily ? `<input type="date" class="rs" id="report-date" aria-label="Report date" value="${esc(p.v)}" max="${S.today}">` : ddHTML(choices, p.v, 'data-rv')}
        <a class="btn alt" href="/admin/reports/monthly-statement?month=${encodeURIComponent((annual ? S.today : p.v).slice(0, 7))}">Monthly statement</a>
        <button class="btn" data-act="print" ${S.report?.key === reportBounds().join('') && !S.report.error ? '' : 'disabled'}>Print / Save PDF</button></div>`;
}

function stmts(rows, [from, to]) {
    const group = type => rows.filter(r => r.type === type);
    const income = group('income'), expense = group('expense');
    const field = (items, key, sign = 1) => r2(items.reduce((total, item) => total + sign * Number(item[key]), 0) / 100);
    const revenue = field(income, 'activity', -1), costs = field(expense, 'activity');
    const assets = field(group('asset'), 'balance'), liabilities = field(group('liability'), 'balance', -1);
    const capital = field(group('equity'), 'balance', -1);
    const earnings = r2(field(income, 'balance', -1) - field(expense, 'balance'));
    const lines = (items, key, sign) => items.filter(item => Number(item[key])).map(item => sr(item.name, sign * Number(item[key]) / 100, 'i')).join('');
    const reportDate = day => displayDate(day, LANG === 'ms' ? 'ms-MY' : 'en-MY');
    const period = { d: ['Daily Report', reportDate(from)], m: ['Monthly Report', monthLabel(S.rp.v)], y: ['Yearly Report', S.rp.v] }[S.rp.k];
    return `<div class="pho"><h1>${esc(S.co.name)}</h1><p><b>${period[0]}</b> ${esc(period[1])}</p>
      <p class="sub">Amounts in Ringgit Malaysia (RM)</p></div>
      <div class="g22"><section class="panel"><div class="ph"><h2>Income Statement</h2></div><p class="sub">${from === to ? reportDate(from) : reportDate(from) + ' – ' + reportDate(to)}</p>
        <div class="tw"><table class="st">${sr('Revenue', revenue, 'h')}${lines(income, 'activity', -1)}
        ${sr('Operating expenses', costs, 'h')}${lines(expense, 'activity', 1)}${sr('Net profit / (loss)', revenue - costs, 'tt')}</table></div></section>
      <section class="panel"><div class="ph"><h2>Statement of Financial Position</h2></div><p class="sub">As at ${reportDate(to)}</p>
        <div class="tw"><table class="st">${sr('Assets', assets, 'h')}${lines(group('asset'), 'balance', 1)}
        ${sr('Liabilities', liabilities, 'h')}${lines(group('liability'), 'balance', -1)}
        ${sr('Equity', capital, 'h')}${lines(group('equity'), 'balance', -1)}${sr('Cumulative earnings', earnings, 'i')}
        ${sr('Total equity and liabilities', liabilities + capital + earnings, 'tt')}</table></div></section></div>
      <p class="sub note">Management reports calculated from posted journal entries.</p>`;
}

function payrollView() {
    const month = S.pm, pt = ptotals(month);
    const choices = periods().map(m => [m, monthLabel(m)]);
    const daily = S.staff.filter(e => e[3] === 'D');
    const records = S.days.filter(row => row[0].startsWith(month));
    const date = month === S.today.slice(0, 7) ? S.today : monthEnd(month);
    const kpis = [['avatar-noah', 'Gross salaries', pt.gross], ['coins', 'Employer contributions', pt.employer], ['growth', 'Total payroll cost', pt.cost]];
    return `<div class="toolbar"><h1>Salary &amp; Wages</h1><div style="margin-left:auto">${ddHTML(choices, month, 'data-pv')}</div>
      <button class="btn" data-act="emp"><i class="m" data-m="plus"></i> Add employee</button></div>
      <div class="kpis">${kpis.map(([icon, name, value]) => kpi(icon, name, money(value))).join('')}</div>
      <section class="panel" style="margin-bottom:20px"><div class="tw"><table><tr><th>Employee</th><th>Days</th><th>EPF / SOCSO / EIS</th>
        <th>Gross pay</th><th>Deductions</th><th>Net pay</th><th>Employer contributions</th><th>Total cost</th><th></th></tr>
        ${pt.rows.map(c => {
            const x = c.staff;
            return `<tr><td><div class="who"><span class="av">${esc(ini(x[0]))}</span><span>${esc(x[0])}<br>
              <small class="sub">${esc(x[1])} · ${x[3] === 'D' ? t('Daily wage') : t('Monthly salary')}</small></span></div></td>
              <td>${x[3] === 'D' ? c.count : '—'}</td><td><input type="checkbox" data-st="${x[5]}" ${x[4] ? 'checked' : ''} ${x[7] ? 'disabled' : ''} aria-label="Apply EPF, SOCSO and EIS"></td>
              <td>${money(c.g)}</td><td>${money(c.eeT)}</td><td><b>${money(c.net)}</b></td><td>${money(c.erT)}</td><td><b>${money(c.cost)}</b></td>
              <td>${x[7] ? 'Archived' : `<button class="btn alt sm" data-rm="${x[5]}">Archive</button>`}</td></tr>`;
        }).join('')}</table></div>${pt.rows.length ? '' : '<p class="sub">No employees for this month.</p>'}</section>
      ${daily.length ? `<section class="panel" style="margin-bottom:20px"><div class="ph"><h2>Daily records</h2></div>
        <div class="wf"><select id="wemp" aria-label="Employee">${daily.map(x => `<option value="${x[5]}" data-rate="${x[2]}">${esc(x[0])}</option>`).join('')}</select>
        <input type="date" id="wdate" max="${S.today}" value="${date}" aria-label="Date">
        <input type="number" class="amt" id="wamt" min="0" step="0.01" value="${daily[0][2]}" aria-label="Amount">
        <button class="btn" data-act="wday">Add day</button></div>
        ${records.length ? `<div class="tw"><table><tr><th>Date</th><th>Employee</th><th>Amount</th><th></th></tr>
          ${records.map(row => `<tr><td>${displayDate(row[0])}</td><td>${esc(row[1])}</td>
            <td><input class="amt" type="number" min="0" step="0.01" value="${row[2]}" data-da="${row[3]}" aria-label="Amount"></td>
            <td><button class="xb" data-dx="${row[3]}" aria-label="Remove">×</button></td></tr>`).join('')}</table></div>`
        : '<p class="sub">No work days recorded for this month.</p>'}</section>` : ''}
      <div class="grid2"><section class="panel"><div class="ph"><h2>Contributions summary</h2></div>
        <div class="tw"><table class="st"><tr><th></th><th>Employee share</th><th>Employer share</th></tr>
        ${Object.entries({ epf: 'EPF', soc: 'SOCSO', eis: 'EIS' }).map(([id, title]) =>
            `<tr><td>${title}</td><td>${money(pt.sum(row => row.ee[id]))}</td><td>${money(pt.sum(row => row.er[id]))}</td></tr>`).join('')}
        <tr class="tt"><td>Total</td><td>${money(pt.employee)}</td><td>${money(pt.employer)}</td></tr></table></div></section>
        <section class="panel"><p class="sub note">Payroll estimates use the assumptions from the draft. Review actual contribution amounts before processing payroll.</p></section></div>`;
}

function reportsView() {
    const bounds = reportBounds();
    const header = rctl();
    if (S.report?.key !== bounds.join('')) return header + '<p role="status">Loading the report…</p>';
    if (S.report.error) return header + `<p role="alert">${esc(S.report.error)}</p>`;
    const rows = S.report.rows;
    const revenue = rows.filter(row => row.type === 'income' && Number(row.activity));
    const max = Math.max(1, ...revenue.map(row => Math.abs(Number(row.activity))));
    return header + stmts(rows, bounds) + `<section class="panel no-print"><div class="ph"><h2>Revenue by category</h2>
      <a href="/admin/reports">Trial balance</a></div><div class="bars">
      ${revenue.map(row => `<div class="bar"><span>${esc(row.name)}</span><i data-w="${Math.abs(row.activity) / max * 100}%"></i><b>${money(-row.activity / 100)}</b></div>`).join('')}
      ${revenue.length ? '' : '<p class="sub">No revenue posted in this period.</p>'}</div></section>`;
}

function receiptList() {
    return `<div class="tw"><table><tr><th>Receipt</th><th>Transaction</th><th>Customer</th>
      <th>Payment date</th><th>Payment method</th><th>Amount</th></tr>
      ${S.receipts.map(r => `<tr data-receipt-row="${esc([r.number, r.document, r.customer, r.reference].join(' ').toLowerCase())}">
      <td>${receiptLink(r.number, r.url)}</td><td>${esc(r.document)}</td><td>${esc(r.customer)}</td>
      <td>${displayDate(r.day)}</td><td>${esc(r.method)}</td><td>${money(r.amount)}</td></tr>`).join('')}</table></div>
      <p class="sub" id="transaction-empty" ${S.receipts.length ? 'hidden' : ''}>No matching receipts.</p>`;
}

function salesList() {
    return `<div class="tw"><table><tr><th>Transaction</th><th>Customer</th><th>Date</th><th>Amount</th><th>Status</th><th>Receipt</th></tr>
      ${S.sales.map(sale => `<tr data-transaction-row="${esc([sale.number, sale.party, sale.receipt_number].join(' ').toLowerCase())}">
      <td>${sale.kind === 'invoice' ? `<button class="btn alt sm" data-doc="${esc(sale.number)}">${esc(sale.number)}</button>` : esc(sale.number)}</td>
      <td>${esc(sale.party)}</td><td>${displayDate(sale.day)}</td><td>${money(sale.amount)}</td>
      <td>${chip(sale.paid ? 'Paid' : 'Unpaid')}</td>
      <td>${sale.receipt_url ? `${receiptLink(sale.receipt_number, sale.receipt_url)}` : '—'}</td></tr>`).join('')}</table></div>
      <p class="sub" id="transaction-empty" ${S.sales.length ? 'hidden' : ''}>No matching transactions.</p>`;
}

function transactionsView(receipts = false) {
    const label = receipts ? 'Find receipt' : 'Find transaction';
    const placeholder = receipts ? 'Receipt, sale, invoice, customer or payment reference' : 'Sale, invoice, receipt or customer';
    return `<div class="toolbar"><h1>Transactions</h1><button class="btn" style="margin-left:auto" data-act="quick-sale">Quick Sale</button></div>
      <nav class="transaction-tabs" aria-label="Transaction views">
        <a href="#transactions" class="btn ${receipts ? 'alt' : ''}" ${receipts ? '' : 'aria-current="page"'}>Transactions</a>
        <a href="#transactions-receipts" class="btn ${receipts ? '' : 'alt'}" ${receipts ? 'aria-current="page"' : ''}>Receipts</a>
      </nav>
      <section class="panel"><div class="toolbar transaction-toolbar"><label>${label}
        <input id="${receipts ? 'receipt-search' : 'transaction-search'}" data-transaction-search type="search" placeholder="${placeholder}">
      </label></div>${receipts ? receiptList() : salesList()}</section>`;
}

function commitmentsView() {
    if (!S.commitments.length) return '';
    return `<section class="panel" style="margin-top:20px"><div class="ph"><h2>Recurring commitments</h2></div><div class="tw"><table>
       <tr><th>Supplier</th><th>Amount</th><th>Frequency</th><th>Next due date</th><th></th></tr>
       ${S.commitments.map(c => `<tr><td>${esc(c.supplier)}</td><td>${money(c.amount)}</td>
       <td>${t(c.frequency.charAt(0).toUpperCase() + c.frequency.slice(1))}</td><td>${displayDate(c.next_due)}</td>
       <td>${c.next_due <= S.today ? `<button class="btn sm" data-commitment-record="${c.id}">Record purchase</button> ` : ''}
       <button class="btn alt sm" data-commitment-stop="${c.id}">Stop commitment</button></td></tr>`).join('')}
       </table></div></section>`;
}

function overviewQuickActions(placement) {
    return `<section class="panel ${placement}"><div class="ph"><h2><img class="hi" data-i="lightning" alt=""> Quick actions</h2></div><div class="qa"><button class="btn" data-act="prod"><span><img class="hi" data-i="package" alt=""> Add product</span><i class="m" data-m="right-arrow"></i></button><button class="btn alt" data-act="buy"><span><img class="hi" data-i="coins" alt=""> Add purchase</span><i class="m" data-m="right-arrow"></i></button><a class="btn alt" style="text-decoration:none;color:var(--text)" href="#reports"><span><img class="hi" data-i="reports" alt=""> View reports</span><i class="m" data-m="right-arrow"></i></a></div><img class="land" data-i="landscape" alt=""></section>`;
}

function supplierTable() {
    return `<div class="tw"><table><tr><th>Supplier</th><th>Phone</th><th>Email</th><th>Unpaid balance</th></tr>
    ${S.suppliers.map(supplier => `<tr><td>${esc(supplier.name)}</td><td>${esc(supplier.phone || '—')}</td>
      <td>${esc(supplier.email || '—')}</td><td>${money(supplier.outstanding)}</td></tr>`).join('')}</table></div>`;
}

function overviewChart(extraClass = '') {
    return `<section class="panel chart-p ${extraClass}" style="margin-bottom:20px"><div class="ph"><h2><img class="hi" data-i="growth" alt=""> Revenue vs Costs</h2><div class="seg">${[['7', '7D'], ['30', '30D'], ['6M', '6M'], ['1Y', '1Y']].map(([n, l]) => `<button data-r="${n}" class="${S.range == n ? 'on' : ''}">${l}</button>`).join('')}</div></div><div class="lg" id="lg"></div><div class="chart" id="chart"></div></section>`;
}

function workspaceDocumentList(kind) {
    const invoice = kind === 'invoice';
    const title = invoice ? 'Invoice' : 'Quotation';
    const action = invoice ? 'new-invoice' : 'quote';
    const createLabel = invoice ? 'New invoice' : 'New quotation';
    const emptyLabel = invoice ? 'No invoices yet.' : 'No quotations yet.';
    const rows = S.txs.filter(row => row[6].kind === kind);
    return `<div class="toolbar"><h1>${title}</h1><button class="btn" data-act="${action}">${createLabel}</button></div>
      <section class="panel">${rows.length ? txTable(rows) : `<p class="sub">${emptyLabel}</p>`}</section>`;
}

const launcherIcons = {
    stall: 'M3 9l2-5h14l2 5v2a2 2 0 0 1-4 0 2 2 0 0 1-4 0 2 2 0 0 1-4 0 2 2 0 0 1-4 0 2 2 0 0 1-2-2V9Zm2 5v6h14v-6m-9 6v-4h4v4',
    purchases: 'M3 4h2l2 11h12l2-8H6m3 12h.01m8 0h.01',
    invoices: 'M6 3h9l4 4v14H6zM14 3v5h5M9 12h7m-7 4h5',
    quotations: 'M4 5h16v12H9l-5 4zM8 9h8m-8 4h5',
    transactions: 'M7 3h10v18l-2-2-3 2-3-2-2 2zm3 5h4m-4 4h4m-4 4h4',
    suppliers: 'M3 5h11v12H3zM14 9h4l3 4v4h-7m-9 2h.01m14 0h.01',
    payroll: 'M4 6h15v13H4a1 1 0 0 1-1-1V6l13-3v3m3 5h-6v4h6',
};

function workspaceLauncher() {
    const apps = [
        ['Quick Sale', 'lightning', '', 'quick-sale'],
        ['Stall POS', 'stall', '/pos'],
        ['Purchases', 'purchases', '', 'buy'],
        ['Invoice', 'invoices', '', 'new-invoice'],
        ['Quotation', 'quotations', '', 'quote'],
        ['Transactions', 'transactions', '#transactions'],
        ['Products', 'package', '#products'],
        ['Customers', 'customers', '#customers'],
        ['Suppliers', 'suppliers', '#suppliers'],
        ['Reports', 'reports', '#reports'],
        ['Salary & Wages', 'payroll', '#payroll'],
        ['Settings', 'settings', '#preferences'],
    ];
    return `<div class="launcher-heading"><h1>Main menu</h1><img data-i="cat" alt=""></div>
      <nav class="workspace-launcher" aria-label="Main menu">${apps.map(([label, icon, href, action]) => {
          const image = launcherIcons[icon]
              ? `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${launcherIcons[icon]}"/></svg>`
              : `<img data-i="${icon}" alt="">`;
          const contents = `<span class="launcher-icon" data-icon="${icon}">${image}</span><span>${label}</span>`;
          return action
              ? `<button class="launcher-app" type="button" data-act="${action}" data-launcher>${contents}</button>`
              : `<a class="launcher-app" href="${href}">${contents}</a>`;
      }).join('')}</nav>`;
}

const mobileViews = {
    launcher: workspaceLauncher,
    invoices: () => workspaceDocumentList('invoice'),
    quotations: () => workspaceDocumentList('quotation'),
    suppliers: () => `<div class="toolbar"><h1>Suppliers</h1><button class="btn" data-act="supplier">Add supplier</button></div><section class="panel">${supplierTable()}</section>`,
    reports: () => overviewChart('no-print') + reportsView(),
};

const V = {
    transactions: transactionsView,
    'transactions-receipts': () => transactionsView(true),
    overview: () => `<div class="hero"><img class="cat" data-i="cat" alt="" style="width:84px"><div><h1>Overview</h1><p class="sub">Here’s how your business is doing today.</p></div><div class="invoice-actions overview-actions"><button class="btn alt" data-act="quick-sale">Quick Sale</button><button class="btn" data-act="new-invoice"><i class="m" data-m="plus"></i> New invoice</button><button class="btn alt" data-act="quote">Quotation</button></div></div>
<div class="kpis">${kpi('coins', 'Revenue', money(seriesFor(S.range).reduce((sum, row) => sum + row.revenue, 0)))}${kpi('package', 'Orders', S.sales.length)}${kpi('customers', 'Customers', S.cust.length)}</div>
${overviewQuickActions("overview-quick-actions-mobile")}
${overviewChart()}
<div class="grid2"><section class="panel"><div class="ph"><h2><img class="hi" data-i="package" alt=""> Transactions</h2><a href="#transactions">View all transactions <i class="m" data-m="right-arrow"></i></a></div>${txTable(S.txs.filter(row => row[6].kind !== 'quotation').slice(0, 4))}</section>
${overviewQuickActions("overview-quick-actions-desktop")}</div>`,
    customers: () => `<div class="toolbar"><h1>Customers</h1><button class="btn" style="margin-left:auto" data-act="cust"><i class="m" data-m="plus"></i> Add customer</button></div><section class="panel tw"><table><tr><th>Name</th><th>Email</th><th>Contact</th><th>Orders</th><th>Total spent</th></tr>${S.cust.map(c => `<tr data-s="${esc([c[0], c[1], c[5]].join(' ').toLowerCase())}"><td><div class="n who">${avh(c[0])}${esc(c[0])}</div></td><td>${esc(c[1])}</td><td>${esc(c[5] || '—')}</td><td>${c[2]}</td><td>${money(c[3])}</td></tr>`).join('')}</table></section>`,
    orders: () => { const l = S.txs.filter(t => S.filter === 'All' || (t[4] === S.filter && !(t[6].kind === 'quotation' && t[6].invoice_number))); return `<div class="toolbar"><h1>Orders</h1><div class="seg" style="margin-left:auto">${['All', 'Paid', 'Pending'].map(f => `<button data-f="${f}" class="${S.filter == f ? 'on' : ''}">${f}</button>`).join('')}</div><div class="invoice-actions"><button class="btn alt" data-act="quick-sale">Quick Sale</button><button class="btn" data-act="new-invoice"><i class="m" data-m="plus"></i> New invoice</button><button class="btn alt" data-act="quote">Quotation</button></div></div><section class="panel">${txTable(l)}</section>`; },
    products: () => `<div class="toolbar"><h1>Products</h1><button class="btn" style="margin-left:auto" data-act="prod"><i class="m" data-m="plus"></i> Add product</button></div><div class="cards">${S.prod.map(p => `<div class="panel pc" data-s="${esc(p[0].toLowerCase())}"><div class="e">${p[4] ? `<img class="pimg" src="${p[4]}" alt="">` : p[3]}</div><b>${esc(p[0])}</b><div class="sub">${money(p[1])}</div><p class="sub">${esc(p[5])}</p><div style="margin-top:8px">${productTracksStock(p) ? (p[2] ? `<span class="chip">${p[2]} in stock</span>` : '<span class="chip warn">Out of stock</span>') : '<span class="chip">Stock not tracked</span>'} <button type="button" class="btn alt sm" data-product="${p[6]}">Edit</button></div></div>`).join('')}</div>`,
    purchases: () => {
        const monthly = S.buy.filter(b => b[7].day.startsWith(S.today.slice(0, 7)));
        const sp = monthly.reduce((a, b) => a + b[5], 0), un = S.buy.filter(b => b[6] == 'Pending').reduce((a, b) => a + b[5], 0), pc = (S.budget > 0 ? Math.round(sp / S.budget * 100) : 0), cats = Object.create(null);
        monthly.forEach(b => cats[b[3]] = (cats[b[3]] || 0) + b[5]);
        const cm = Math.max(1, ...Object.values(cats));
        return `<div class="toolbar"><h1>Purchases</h1><div class="invoice-actions"><button class="btn" data-act="buy"><i class="m" data-m="plus"></i> Add purchase</button><button class="btn alt" data-act="purchase-category">Add category</button><button class="btn alt" data-act="supplier">Add supplier</button></div></div>
<div class="kpis"><div class="panel kpi"><img class="e" data-i="coins" alt=""><div><small>Spent this month</small><strong>${money(sp)}</strong></div></div><div class="panel kpi"><img class="e" data-i="growth" alt=""><div><small>Budget left</small><strong>${money(Math.max(0, S.budget - sp))}</strong></div></div><div class="panel kpi"><img class="e" data-i="clock" alt=""><div><small>Unpaid bills</small><strong>${money(un)}</strong></div></div></div>
<section class="panel" style="margin-bottom:20px"><div class="ph"><h2>Monthly budget</h2><span class="chip ${pc >= 80 ? 'warn' : ''}">${pc >= 100 ? 'Over budget' : pc >= 80 ? 'Near the limit' : 'Within budget'}</span></div><div class="meter ${pc >= 80 ? 'hot' : ''}"><i style="width:${Math.min(pc, 100)}%"></i></div><p class="sub" style="margin-top:8px"><b>${money(sp)}</b> / ${money(S.budget)} · ${pc}%</p></section>
<div class="grid2"><section class="panel"><div class="tw"><table><tr><th>Purchase</th><th>Supplier</th><th>Item</th><th>Date</th><th>Amount</th><th>Status</th></tr>${S.buy.map(b => `<tr data-s="${esc(b.slice(0, 7).join(' ').toLowerCase())}"><td><b>${esc(b[0])}</b>${b[7].reference ? `<br><small>${esc(b[7].reference)}</small>` : ''}</td><td>${esc(b[1])}</td><td>${[].concat(b[2]).map(x => `<div>• ${esc(x)}</div>`).join('')}<small class="sub">${esc(b[3])}</small></td><td>${esc(b[4])}</td><td>${money(b[5])}</td><td>${chip(b[6])}${b[6] == 'Pending' ? ` <button class="btn alt sm" data-pay="${esc(b[0])}">Mark paid</button>` : ''}</td></tr>`).join('')}</table></div></section>
<section class="panel"><div class="ph"><h2>Spending by category</h2></div><div class="bars">${Object.entries(cats).map(([k, v]) => `<div class="bar"><span>${esc(k)}</span><i data-w="${v / cm * 100}%"></i><b>RM${v.toLocaleString()}</b></div>`).join('')}</div></section></div>
${commitmentsView()}
<section class="panel" style="margin-top:20px"><details><summary>Suppliers (${S.suppliers.length})</summary>
  ${supplierTable()}</details></section>`;
    },
    payroll: payrollView,
    reports: reportsView,
    preferences: () => `<div class="ph"><h1>Settings</h1><button id="save-workspace" class="btn" data-act="settings">Save settings</button></div><div class="grid2" style="margin-bottom:20px">
      <section class="panel"><h2>Stall POS</h2>
        <a href="/admin/pos-staff">Manage cashiers</a> · <a href="/pos/login">Cashier login</a>
      </section>
      <section class="panel"><h2>Data backup</h2><p class="sub">Download a copy of your records and settings.</p>
        <form style="margin-top:12px" method="post" action="${esc($('meta[name=backup-url]').content)}">
          <input type="hidden" name="_token" value="${esc(csrf)}"><button class="btn alt" type="submit">Download backup</button>
        </form></section>
      <section class="panel"><h2>Accounting</h2><p class="sub">Create liability and equity accounts in the chart, then record their balances in the journal.</p>
        <div style="margin-top:12px"><a href="/admin/accounts">Chart of accounts</a> · <a href="/admin/journal#manual-entry">Manual journal entry</a></div>
      </section></div><div class="grid2"><section class="panel"><h2 style="margin-bottom:8px">Theme</h2><p class="sub" style="margin-bottom:10px">Pick the look that suits your shop.</p>${Object.entries(THEMES).map(([k, v]) => `<div class="row"><span><i class="dot" style="background:${v[1]}"></i> ${v[0]}</span>${document.documentElement.dataset.theme == k ? '<span class="chip">Active</span>' : `<button class="btn alt" data-theme="${esc(k)}">Use ${v[0]}</button>`}</div>`).join('')}</section><section class="panel"><label>Default language<select id="default-language"><option value="ms" ${S.settingsLanguage === 'ms' ? 'selected' : ''}>Bahasa Melayu</option><option value="en" ${S.settingsLanguage === 'en' ? 'selected' : ''}>English</option></select></label><label class="chk"><input type="checkbox" id="quick-sale-custom" ${S.quickSaleCustomDraft ? 'checked' : ''}> <span>Allow custom items in Quick Sale</span></label><h2 style="margin-bottom:8px">Notifications</h2><div class="row"><span>Show new orders</span><input type="checkbox" data-n="email" ${S.notify.email ? 'checked' : ''}></div><div class="row"><span>Show unpaid supplier balances</span><input type="checkbox" data-n="push" ${S.notify.push ? 'checked' : ''}></div></section></div><div class="grid2" style="margin-top:20px"><section class="panel"><h2 style="margin-bottom:8px">Logo</h2><p class="sub" style="margin-bottom:12px">Upload an image to replace the castle in the sidebar.</p><div class="row"><img data-i="castle" alt="" style="width:64px;height:64px;object-fit:contain;background:var(--side);border-radius:6px;padding:6px"><span><label class="btn up" style="display:inline-block;margin:0">Change logo<input class="vh" id="logoIn" type="file" accept="image/*"></label> <button class="btn alt" data-logo="reset">Reset logo</button></span></div></section><section class="panel"><h2 style="margin-bottom:8px">Purchase budget</h2><p class="sub" style="margin-bottom:12px">Set a monthly limit. Purchases shows when you are near it.</p><label>Monthly purchase budget (MYR)<input id="budgetIn" type="number" step="0.01" min="0" value="${S.budget}"></label></section></div>${setDocs()}`
};

function seriesFor(range) {
    const end = new Date(S.today + 'T12:00:00'), long = range === '1Y', weekly = range === '6M';
    const count = long ? 12 : weekly ? 26 : Number(range);
    return Array.from({ length: count }, (_, index) => {
        const offset = count - 1 - index;
        const start = new Date(end);
        const until = new Date(end);
        if (long) {
            start.setDate(1);
            start.setMonth(start.getMonth() - offset);
            until.setTime(start.valueOf());
            until.setMonth(until.getMonth() + 1, 0);
        } else {
            until.setDate(until.getDate() - offset * (weekly ? 7 : 1));
            start.setTime(until.valueOf());
            if (weekly) start.setDate(start.getDate() - 6);
        }
        const from = dateKey(start), to = dateKey(until);
        const bucket = S.chartData.filter(row => row.day >= from && row.day <= to);
        const total = key => bucket.reduce((sum, row) => sum + Number(row[key]), 0) / 100;
        const text = long ? MON[start.getMonth()] : MON[start.getMonth()] + ' ' + start.getDate();
        return { revenue: total('revenue'), expense: total('expense'), text };
    });
}

function chart() {
    const el = $('#chart');
    if (!el)
        return;
    const bins = seriesFor(S.range), d = bins.map(row => row.revenue), c = bins.map(row => row.expense);
    const n = d.length, W = 800, H = 250, L = 90, R = 14, T = 14, B = 26;
    const high = Math.max(1, ...d, ...c), low = Math.min(0, ...d, ...c);
    const step = Math.max(1, Math.ceil((high - low) / 5)), max = low + 5 * step;
    const x = i => L + i * (W - L - R) / (n - 1), y = v => T + (H - T - B) * ((max - v) / (max - low));
    const SH = S.show;
    const cp = c.map((v, i) => `${x(i)},${y(v)}`).join(' ');
    $('#lg').innerHTML = `<button class="lgb${SH.rev ? ' on' : ''}" data-sr="rev" aria-pressed="${!!SH.rev}"><i class="ln"></i> Revenue</button><button class="lgb${SH.cost ? ' on' : ''}" data-sr="cost" aria-pressed="${!!SH.cost}"><i class="ln dash"></i> Costs</button>`;
    let g = '';
    for (let i = 0; i <= 5; i++) { const v = low + i * step;
        g += `<line x1="${L}" x2="${W - R}" y1="${y(v)}" y2="${y(v)}" stroke="var(--grid)"/><text x="${L - 8}" y="${y(v) + 4}" text-anchor="end">${'RM' + v.toLocaleString()}</text>`; }
    d.forEach((_, i) => { const tk = i % Math.max(1, Math.ceil(n / 9)) === 0 ? bins[i].text : ''; if (tk)
        g += `<text x="${x(i)}" y="${H - 6}" text-anchor="middle">${tk}</text>`; });
    const pts = d.map((v, i) => `${x(i)},${y(v)}`).join(' ');
    el.innerHTML = `<svg class="${SH.rev ? '' : 'hr'} ${SH.cost ? '' : 'hc'}" viewBox="0 0 ${W} ${H}" role="img" aria-label="Revenue trend chart">${g}<polygon class="rv" points="${x(0)},${y(0)} ${pts} ${x(n - 1)},${y(0)}" fill="var(--chart)" opacity=".18"/><polyline class="rv" points="${pts}" fill="none" stroke="var(--chart)" stroke-width="3"/>${d.map((v, i) => `<circle class="rv" cx="${x(i)}" cy="${y(v)}" r="4" fill="var(--panel)" stroke="var(--chart)" stroke-width="2.5"/>`).join('')}<polyline class="cs" points="${cp}" fill="none" stroke="var(--cost)" stroke-width="2.5" stroke-dasharray="7 5"/>${c.map((v, i) => `<rect class="cs" x="${x(i) - 3.5}" y="${y(v) - 3.5}" width="7" height="7" fill="var(--panel)" stroke="var(--cost)" stroke-width="2"/>`).join('')}<rect class="cs" id="hc" width="12" height="12" fill="var(--cost)" stroke="var(--panel)" stroke-width="2"/><circle class="rv" id="hp" r="7" fill="var(--chart)" stroke="var(--panel)" stroke-width="3"/></svg><div class="tip" id="tip"></div>`;
    const svg = el.firstChild, hp = $('#hp'), hc = $('#hc'), tip = $('#tip');
    const show = i => { hp.setAttribute('cx', x(i)); hp.setAttribute('cy', y(d[i])); hc.setAttribute('x', x(i) - 6); hc.setAttribute('y', y(c[i]) - 6); const m = money, yy = SH.rev ? y(d[i]) : y(c[i]); tip.innerHTML = `<b>${bins[i].text}</b>` + (SH.rev ? `<br>${t('Revenue')}: ${m(d[i])}` : '') + (SH.cost ? `<br>${t('Costs')}: ${m(c[i])}` : '') + (SH.rev && SH.cost ? `<br>${t('Profit')}: ${m(d[i] - c[i])}` : ''); tip.style.left = Math.min(86, Math.max(14, x(i) / W * 100)) + '%'; tip.style.top = (yy / H * svg.getBoundingClientRect().height) + 'px'; };
    show(n - 1);
    svg.addEventListener('pointermove', e => { const r = svg.getBoundingClientRect(), px = (e.clientX - r.left) / r.width * W; show(Math.max(0, Math.min(n - 1, Math.round((px - L) / ((W - L - R) / (n - 1)))))); });
    svg.addEventListener('pointerleave', () => show(n - 1));
}

function render() {
    if (!workspaceReady) return;
    const hash = location.hash.slice(1);
    const page = hash === 'receipts' ? 'transactions-receipts' : hash;
    const mobile = document.documentElement.dataset.workspaceView === 'mobile';
    const v = Object.hasOwn(V, page) || (mobile && Object.hasOwn(mobileViews, page))
        ? page : mobile ? 'launcher' : 'overview';
    const navPage = v === 'transactions-receipts' ? 'transactions' : v;
    const menuLink = $('#mobile-menu-link');
    if (menuLink) menuLink.hidden = v === 'launcher';
    $('#nav').innerHTML = NAV.map(([id, icon, label, href = `#${id}`]) => {
        const graphic = icon === 'dollar'
            ? '<svg class="ni" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 3v18m4-14H9.5a2.5 2.5 0 0 0 0 5h5a2.5 2.5 0 0 1 0 5H7"/></svg>'
            : `<img class="ni" data-i="${icon}" alt="">`;
        return `<a href="${href}" ${id === navPage ? 'class="on" aria-current="page"' : ''}>${graphic}${label}</a>`;
    }).join('');
    $('#crumb').textContent = NAV.find(([id]) => id === navPage)?.[2] ?? 'Overview';
    const view = mobile && Object.hasOwn(mobileViews, v) ? mobileViews[v] : V[v];
    $('#view').innerHTML = view();
    $('.site-credit').classList.toggle('no-print', v !== 'reports');
    chart();
    if (v === 'reports') loadReport();
    tr($('.app'));
    cardify();
    paint();
    requestAnimationFrame(() => document.querySelectorAll('.bar i').forEach(b => b.style.width = b.dataset.w));
    $('#side').classList.remove('open');
}

function cardify() { const sm = window.innerWidth <= 700; document.querySelectorAll('#view .tw table:not(.st)').forEach(tb => { const hs = [...tb.querySelector('tr').children].map(h => h.textContent.trim()); tb.querySelectorAll('tr').forEach((r, i) => { if (i)
    [...r.children].forEach((c, j) => c.dataset.lb = hs[j] || ''); }); tb.classList.remove('rt'); const w = tb.parentElement; if (sm || (window.innerWidth <= 1100 && w.scrollWidth > w.clientWidth + 1))
    tb.classList.add('rt'); }); }

window.addEventListener('resize', () => { clearTimeout(cardify.t); cardify.t = setTimeout(cardify, 150); });

document.addEventListener('click', e => { const l = document.getElementById('ddl'); if (!l)
    return; const b = e.target.closest('#ddb'); if (b) {
    const o = l.hidden;
    l.hidden = !o;
    b.setAttribute('aria-expanded', String(o));
}
else if (!e.target.closest('#ddl'))
    l.hidden = true; });

document.addEventListener('keydown', e => { const l = document.getElementById('ddl'); if (e.key == 'Escape' && l && !l.hidden) {
    l.hidden = true;
    document.getElementById('ddb').focus();
} });

