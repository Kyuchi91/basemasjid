/* views.js — Pages and rendering: tables, the page views object V, charts, reports UI, render(), responsive table cards. */

const chip = s => `<span class="chip ${s == 'Paid' ? '' : 'warn'}">${s == 'Paid' ? '<i class="m" data-m="checkmark"></i>' : '<img data-i="clock" alt="">'} ${s}</span>`;

const kpi = (e, l, v, d) => `<div class="panel kpi"><img class="e" data-i="${e}" alt=""><div><small>${l}</small><strong>${v}</strong></div>${d ? `<span class="chip up">${d}</span>` : ''}</div>`;

const ddHTML = (it, cur, at) => `<div class="dd"><button type="button" class="rs ddb" id="ddb" title="Period" aria-haspopup="listbox" aria-expanded="false"><span>${esc(it.find(x => x[0] == cur)?.[1] ?? cur)}</span><span aria-hidden="true">▾</span></button><ul class="ddl" id="ddl" role="listbox" hidden>${it.map(x => `<li role="presentation"><button type="button" role="option" ${at}="${x[0]}" aria-selected="${x[0] == cur}">${x[1]}</button></li>`).join('')}</ul></div>`;

const sr = (label, value, cls = '') => `<tr class="${cls}"><td>${esc(label)}</td><td>${typeof value === 'number' ? money(value) : '—'}</td></tr>`;

function rctl() {
    const p = S.rp, annual = p.k === 'y', daily = p.k === 'd';
    const statementMonth = encodeURIComponent(annual ? p.v + S.today.slice(4, 7) : p.v.slice(0, 7));
    const statementYear = encodeURIComponent(p.v.slice(0, 4));
    const choices = annual ? [...new Set(periods().map(m => m.slice(0, 4)))].map(y => [y, y]) : periods().map(m => [m, monthLabel(m)]);
    return `<div class="toolbar report-period no-print"><h1>Reports</h1>
        <div class="seg" role="group" aria-label="Report period" style="margin-left:auto">
        ${Object.entries({ d: 'Daily', m: 'Monthly', y: 'Yearly' }).map(([key, label]) =>
            `<button data-rk="${key}" class="${p.k === key ? 'on' : ''}" aria-pressed="${p.k === key}">${label}</button>`).join('')}</div>
        ${daily ? `<input type="date" class="rs" id="report-date" aria-label="Report date" value="${esc(p.v)}" max="${S.today}">` : ddHTML(choices, p.v, 'data-rv')}
      </div>
      <div class="toolbar report-actions no-print">
        <a class="btn alt" href="${ANNUAL_STATEMENT_URL}?year=${statementYear}">Annual statements</a>
        <a class="btn alt" href="${MONTHLY_STATEMENT_URL}?month=${statementMonth}">Monthly statement</a>
        <a class="btn alt" href="${FRIDAY_STATEMENT_URL}?month=${statementMonth}">Friday collection statement</a>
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
    const period = { d: ['Daily Report', displayDate(from)], m: ['Monthly Report', monthLabel(S.rp.v)], y: ['Yearly Report', S.rp.v] }[S.rp.k];
    return `<div class="pho"><h1>${esc(S.co.name)}</h1><p><b>${period[0]}</b> ${esc(period[1])}</p>
      <p class="sub">Amounts in Ringgit Malaysia (RM)</p></div>
      <div class="g22"><section class="panel"><div class="ph"><h2>Income Statement</h2></div><p class="sub">${from === to ? displayDate(from) : displayDate(from) + ' – ' + displayDate(to)}</p>
        <div class="tw"><table class="st">${sr('Revenue', revenue, 'h')}${lines(income, 'activity', -1)}
        ${sr('Operating expenses', costs, 'h')}${lines(expense, 'activity', 1)}${sr('Net profit / (loss)', revenue - costs, 'tt')}</table></div></section>
      <section class="panel"><div class="ph"><h2>Statement of Financial Position</h2></div><p class="sub">As at ${displayDate(to)}</p>
        <div class="tw"><table class="st">${sr('Assets', assets, 'h')}${lines(group('asset'), 'balance', 1)}
        ${sr('Liabilities', liabilities, 'h')}${lines(group('liability'), 'balance', -1)}
        ${sr('Equity', capital, 'h')}${lines(group('equity'), 'balance', -1)}${sr('Cumulative earnings', earnings, 'i')}
        ${sr('Total equity and liabilities', liabilities + capital + earnings, 'tt')}</table></div></section></div>
      <p class="sub note">Management reports calculated from posted journal entries.</p>`;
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
      <a href="/admin/reports?from=${bounds[0]}&amp;to=${bounds[1]}#trial-balance">Trial balance</a></div><div class="bars">
      ${revenue.map(row => `<div class="bar"><span>${esc(row.name)}</span><i data-w="${Math.abs(row.activity) / max * 100}%"></i><b>${money(-row.activity / 100)}</b></div>`).join('')}
      ${revenue.length ? '' : '<p class="sub">No revenue posted in this period.</p>'}</div></section>`;
}

function treasuryDescription(purpose, category) {
    const description = purpose || category || '—';
    const label = category && category !== description && !description.endsWith(' · ' + category) ? `<br><small class="sub">${esc(category)}</small>` : '';
    return `<span translate="no">${esc(description)}${label}</span>`;
}

function treasuryActions(id) {
    if (!id) return '';
    return `<div class="invoice-actions">
      <button class="btn alt sm" type="button" data-treasury-edit="${id}">Edit</button>
      <button class="btn alt sm" type="button" data-treasury-delete="${id}">Delete</button>
    </div>`;
}

function receiptList(receipts, actions = false) {
    return `<div class="tw"><table><tr><th>Receipt</th><th>Received from</th><th>Description</th><th>Payment date</th><th>Amount</th>${actions ? '<th>Actions</th>' : ''}</tr>
      ${receipts.map(r => `<tr data-receipt-row="${esc([r.number, r.customer, r.purpose, r.category, r.document, r.reference].join(' ').toLowerCase())}">
      <td>${receiptLink(r.number, r.url)}</td><td translate="no">${esc(r.customer)}</td><td>${treasuryDescription(r.purpose, r.category)}</td>
      <td>${displayDate(r.day)}</td><td>${money(r.amount)}</td>${actions ? `<td>${treasuryActions(r.editable_id)}</td>` : ''}</tr>`).join('')}</table></div>`;
}

function treasuryList(expense) {
    const title = expense ? 'Expenses' : 'Income';
    const action = expense ? 'New payment voucher' : 'Record income';
    const empty = expense ? 'No matching expenses.' : 'No matching receipts.';
    const list = expense ? S.expenses : S.receipts;
    const table = expense
        ? `<div class="tw"><table><tr><th>Voucher number</th><th>Recipient</th><th>Description</th><th>Payment date</th><th>Payment method</th><th>Amount</th><th>Actions</th></tr>
          ${list.map(row => `<tr data-transaction-row="${esc([row.number, row.party, row.purpose, row.category, row.method, row.reference].join(' ').toLowerCase())}">
          <td><span>${row.url ? `<a href="${esc(row.url)}">${esc(row.number)}</a>` : esc(row.number || '—')}
            ${row.reference ? `<br><small>${esc(row.reference)}</small>` : ''}</span></td><td translate="no">${esc(row.party)}</td>
          <td>${treasuryDescription(row.purpose, row.category)}</td><td>${displayDate(row.day)}</td><td><span>${esc(row.method)}${row.account ? `<br><small translate="no">${esc(row.account)}</small>` : ''}</span></td><td>${money(row.amount)}</td><td>${treasuryActions(row.editable_id)}</td></tr>`).join('')}</table></div>`
        : receiptList(list, true);
    return `<div class="toolbar treasury-toolbar"><h1>${title}</h1>
      <div class="invoice-actions"><button class="btn" data-act="${expense ? 'expense' : 'receipt'}">${action}</button>
        <button class="btn alt" data-act="${expense ? 'expense-category' : 'income-category'}">Add category</button>
        <a class="btn alt" href="${expense ? EXPENSE_STATEMENT_URL : INCOME_STATEMENT_URL}">${expense ? 'Expense statement' : 'Income statement'}</a>
        ${expense ? '<a class="btn alt" href="#purchases">Purchases</a>' : S.fridayCollectionAccount
            ? '<button class="btn alt" data-act="friday-collection">Record Friday collection</button>' : ''}
      </div></div>
      <section class="panel treasury-list">${list.length ? `<div class="toolbar transaction-toolbar"><label>${expense ? 'Find expense' : 'Find receipt'}
        <input data-transaction-search type="search"></label></div>${table}
        <p class="sub" role="status" id="transaction-empty" hidden>${empty}</p>`
          : `<p class="sub">${expense ? 'No expenses yet.' : 'No receipts yet.'}</p>`}</section>`;
}

function statementItems(filters) {
    const { month, tab, year } = filters;
    const yearly = tab === 'yearly';
    const period = year || month.slice(0, 4);
    const monthParam = '?month=' + encodeURIComponent(month);
    const annualUrl = ANNUAL_STATEMENT_URL + '?year=' + encodeURIComponent(period);
    const annualView = annualUrl + '&' + new URLSearchParams({ from: 'transactions', month, page: filters.page });
    const reports = yearly ? [
        ['Full annual statement', annualView, annualUrl],
        ['Cash flow summary', annualView + '#annual-summary', annualUrl, 'summary'],
        ['Annual income statement', annualView + '#annual-income', annualUrl, 'income'],
        ['Annual expense statement', annualView + '#annual-expense', annualUrl, 'expense'],
        ['Annual Friday collections', annualView + '#annual-friday', annualUrl, 'friday'],
    ] : [
        ['Monthly statement', MONTHLY_STATEMENT_URL + monthParam],
        ['Income statement', INCOME_STATEMENT_URL + monthParam],
        ['Expense statement', EXPENSE_STATEMENT_URL + monthParam],
        ['Friday collection statement', FRIDAY_STATEMENT_URL + monthParam],
    ];

    return reports.map(([label, viewUrl, pdfUrl = viewUrl, group]) => `<li>
            <strong>${label}</strong>
            <div class="transaction-statement-actions">
              <a class="btn alt sm" href="${esc(viewUrl)}" aria-label="${esc(t('View') + ' · ' + t(label))}">View</a>
              <button type="button" class="btn sm" data-statement-download data-statement-url="${esc(pdfUrl)}"
                ${group ? `data-annual-group="${group}"` : ''} aria-label="${esc(t('Download PDF') + ' · ' + t(label))}">Download PDF</button>
            </div>
          </li>`).join('');
}

function transactionStatements(filters) {
    const { month, tab, year } = filters;
    const yearly = tab === 'yearly';
    const period = year || month.slice(0, 4);
    return `<section class="panel transaction-statements no-print" data-statement-result>
        <form id="transactions-filter" class="toolbar" lang="${LANG}">
          ${yearly
              ? `<label>Statement year <input type="text" name="year" inputmode="numeric" value="${esc(period)}" pattern="(?!0000)[0-9]{4}" maxlength="4" required></label>`
              : `<label>Statement month <input type="month" name="month" value="${esc(month)}" placeholder="YYYY-MM" min="0001-01" max="9999-12" pattern="(?!0000)[0-9]{4}-(0[1-9]|1[0-2])" required></label>`}
          <button class="btn alt" type="button" data-current-period>${yearly ? 'This year' : 'This month'}</button>
        </form>
        <ul class="transaction-statement-list">${statementItems(filters)}</ul>
        <p data-statement-status role="status"></p>
      </section>`;
}

function transactionsView() {
    return `<div class="toolbar transaction-heading no-print"><h1>Transactions</h1>
        <div class="seg transaction-periods no-print" role="tablist" aria-label="Period">
          <button type="button" id="transactions-monthly" role="tab" data-transaction-tab="monthly" aria-controls="transactions-panel">Monthly</button>
          <button type="button" id="transactions-yearly" role="tab" data-transaction-tab="yearly" aria-controls="transactions-panel">Yearly</button>
        </div>
      </div>
      <div id="transactions-panel" role="tabpanel" tabindex="0">
          <div id="transactions-statements"></div>
          <div id="transactions-list"></div>
        </div>`;
}

function updateTransactionsView() {
    const filters = transactionFilters();
    const panel = $('#transactions-panel');
    const selected = $('#transactions-' + filters.tab);
    const activeTab = document.activeElement?.matches('[data-transaction-tab]');
    for (const tab of document.querySelectorAll('[data-transaction-tab]')) {
        const active = tab === selected;
        tab.classList.toggle('on', active);
        tab.setAttribute('aria-selected', String(active));
        tab.tabIndex = active ? 0 : -1;
    }
    if (activeTab && document.activeElement !== selected) selected.focus();
    panel.setAttribute('aria-labelledby', selected.id);
    const statements = $('#transactions-statements');
    const statementKey = [filters.tab, filters.month, filters.page, filters.year, LANG].join('/');
    if (statements.dataset.period !== statementKey) {
        // Keep the active date field and its caret when a valid edit refreshes the reports.
        const form = $('#transactions-filter');
        const field = form?.elements[filters.tab === 'yearly' ? 'year' : 'month'];
        const period = filters.tab === 'yearly' ? filters.year || filters.month.slice(0, 4) : filters.month;
        const keepForm = form?.lang === LANG && field?.value === period;
        if (keepForm) {
            statements.querySelector('.transaction-statement-list').innerHTML = statementItems(filters);
            statements.querySelector('[data-statement-status]').textContent = '';
        } else {
            statements.innerHTML = transactionStatements(filters);
        }
        statements.dataset.period = statementKey;
    }
    $('#transactions-list').innerHTML = filters.tab === 'monthly' ? monthlyTransactionsView(filters) : '';
}

function monthlyTransactionsView(filters) {
    const query = monthlyTransactionQuery(filters);
    const state = S.transactions?.query === query ? S.transactions : null;
    if (state?.error) return `<p role="alert">${esc(state.error)}</p><button class="btn alt" type="button" data-act="retry-transactions">Retry</button>`;
    if (!state?.result) return '<p role="status">Loading transactions…</p>';
    const { rows, page, hasMore } = state.result;
    const amount = sen => sen ? money(sen / 100) : '—';
    const table = rows.length
        ? `<div class="tw"><table><thead><tr><th>Date</th><th>Description</th><th>Account / Method</th><th>Money in</th><th>Money out</th><th>Actions</th></tr></thead>
            <tbody>${rows.map(row => `<tr><td>${displayDate(row.day)}</td><td>${treasuryDescription(row.memo, row.category)}</td>
              <td><span><span translate="no">${esc(row.account)}</span>${row.method === '—' || row.method === row.account ? '' : `<br><small>${esc(row.method)}</small>`}${row.cheque_number ? `<br><small>No. cek: ${esc(row.cheque_number)}</small>` : ''}</span></td>
              <td>${amount(row.received)}</td><td>${amount(row.paid)}</td><td>${treasuryActions(row.editable_id)}</td></tr>`).join('')}</tbody></table></div>`
        : '<p class="sub">No transactions for this month.</p>';
    const pager = page > 1 || hasMore
        ? `<nav class="transaction-page-links" aria-label="Transaction pages">
            ${page > 1 ? `<a class="btn alt sm" href="${esc(transactionHash({ ...filters, page: page - 1 }))}">Previous</a>` : ''}
            ${hasMore ? `<a class="btn alt sm" href="${esc(transactionHash({ ...filters, page: page + 1 }))}">Next</a>` : ''}
          </nav>`
        : '';
    return `<section class="panel">${table}${pager}</section>`;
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
    return `<section class="panel ${placement}"><div class="ph"><h2>Quick actions</h2></div><div class="qa">
      <button class="btn" data-act="receipt">Record income</button>
      <button class="btn alt" data-act="expense">Record expense</button>
      <button class="btn alt" data-act="buy">Add purchase</button>
      <a class="btn alt" href="#transactions">Transactions</a>
      </div></section>`;
}

function supplierTable() {
    return `<div class="tw"><table><tr><th>Supplier</th><th>Phone</th><th>Email</th><th>Unpaid balance</th></tr>
    ${S.suppliers.map(supplier => `<tr><td>${esc(supplier.name)}</td><td>${esc(supplier.phone || '—')}</td>
      <td>${esc(supplier.email || '—')}</td><td>${money(supplier.outstanding)}</td></tr>`).join('')}</table></div>`;
}

function overviewChart(extraClass = '') {
    return `<section class="panel chart-p ${extraClass}" style="margin-bottom:20px"><div class="ph"><h2><img class="hi" data-i="growth" alt=""> Revenue vs Costs</h2><div class="seg">${[['7', '7D'], ['30', '30D'], ['6M', '6M'], ['1Y', '1Y']].map(([n, l]) => `<button data-r="${n}" class="${S.range == n ? 'on' : ''}">${l}</button>`).join('')}</div></div><div class="lg" id="lg"></div><div class="chart" id="chart"></div></section>`;
}

const launcherIcons = {
    purchases: 'M3 4h2l2 11h12l2-8H6m3 12h.01m8 0h.01',
    voucher: 'M6 3h9l4 4v14H6zM14 3v5h5M9 12h7m-7 4h5',
    receipt: 'M7 3h10v18l-2-2-3 2-3-2-2 2zm3 5h4m-4 4h4m-4 4h4',
    statement: 'M5 3h10l4 4v14H5zM14 3v5h5M8 12h8m-8 4h8',
    transactions: 'M4 7h16m-4-4 4 4-4 4M20 17H4m4 4-4-4 4-4',
};

function workspaceLauncher() {
    const apps = [
        ['Income', 'receipt', '#income'],
        ['Expenses', 'voucher', '#expenses'],
        ['Transactions', 'transactions', '#transactions'],
        ['Monthly statement', 'statement', MONTHLY_STATEMENT_URL],
        ['Friday collection statement', 'coins', FRIDAY_STATEMENT_URL],
        ['Reports', 'reports', '#reports'],
        ['Settings', 'settings', '#preferences'],
    ];
    return `<div class="launcher-heading"><h1>Main menu</h1></div>
      <nav class="workspace-launcher" aria-label="Main menu">${apps.map(([label, icon, href]) => {
          const image = launcherIcons[icon]
              ? `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${launcherIcons[icon]}"/></svg>`
              : `<img data-i="${icon}" alt="">`;
          const contents = `<span class="launcher-icon" data-icon="${icon}">${image}</span><span>${label}</span>`;
          return `<a class="launcher-app" href="${href}">${contents}</a>`;
      }).join('')}</nav>`;
}

const mobileViews = {
    launcher: workspaceLauncher,
    reports: () => overviewChart('no-print') + reportsView(),
};

const V = {
    transactions: transactionsView,
    income: () => treasuryList(false),
    expenses: () => treasuryList(true),
    overview: () => `<div class="hero masjid-hero"><img data-i="mosque" alt="" width="68"><div><h1 translate="no">${esc(S.co.name)}</h1><p class="sub">Treasurer overview</p></div></div>
<div class="kpis">${kpi('coins', 'Receipts', S.receipts.length)}${kpi('package', 'Expenses', S.expenses.length)}${kpi('growth', 'Revenue', money(seriesFor(S.range).reduce((sum, row) => sum + row.revenue, 0)))}</div>
${overviewQuickActions('overview-quick-actions-mobile')}
${overviewChart()}
<div class="grid2"><section class="panel"><div class="ph"><h2>Recent receipts</h2><a href="#income">View receipts</a></div>
${S.receipts.length ? receiptList(S.receipts.slice(0, 4)) : '<p class="sub">No receipts yet.</p>'}</section>
${overviewQuickActions('overview-quick-actions-desktop')}</div>`,
    purchases: () => {
        const monthly = S.buy.filter(b => b[7].day.startsWith(S.today.slice(0, 7)));
        const sp = monthly.reduce((a, b) => a + b[5], 0), un = S.buy.filter(b => b[6] == 'Pending').reduce((a, b) => a + b[5], 0), pc = (S.budget > 0 ? Math.round(sp / S.budget * 100) : 0), cats = Object.create(null);
        monthly.forEach(b => cats[b[3]] = (cats[b[3]] || 0) + b[5]);
        const cm = Math.max(1, ...Object.values(cats));
        return `<div class="toolbar"><h1>Purchases</h1><div class="invoice-actions"><button class="btn" data-act="buy"><i class="m" data-m="plus"></i> Add purchase</button><button class="btn alt" data-act="purchase-category">Add category</button><button class="btn alt" data-act="supplier">Add supplier</button></div></div>
<div class="kpis"><div class="panel kpi"><img class="e" data-i="coins" alt=""><div><small>Spent this month</small><strong>${money(sp)}</strong></div></div><div class="panel kpi"><img class="e" data-i="growth" alt=""><div><small>Budget left</small><strong>${money(Math.max(0, S.budget - sp))}</strong></div></div><div class="panel kpi"><img class="e" data-i="clock" alt=""><div><small>Unpaid bills</small><strong>${money(un)}</strong></div></div></div>
<section class="panel" style="margin-bottom:20px"><div class="ph"><h2>Monthly budget</h2><span class="chip ${pc >= 80 ? 'warn' : ''}">${pc >= 100 ? 'Over budget' : pc >= 80 ? 'Near the limit' : 'Within budget'}</span></div><div class="meter ${pc >= 80 ? 'hot' : ''}"><i style="width:${Math.min(pc, 100)}%"></i></div><p class="sub" style="margin-top:8px"><b>${money(sp)}</b> / ${money(S.budget)} · ${pc}%</p></section>
<div class="grid2"><section class="panel"><div class="tw"><table><tr><th>Purchase</th><th>Supplier</th><th>Item</th><th>Date</th><th>Amount</th><th>Status</th></tr>${S.buy.map(b => `<tr data-s="${esc(b.slice(0, 7).join(' ').toLowerCase())}"><td><b>${esc(b[0])}</b>${b[7].reference ? `<br><small>${esc(b[7].reference)}</small>` : ''}</td><td>${esc(b[1])}</td><td>${[].concat(b[2]).map(x => `<div>• ${esc(x)}</div>`).join('')}<small class="sub">${esc(b[3])}</small></td><td>${esc(b[4])}</td><td>${money(b[5])}</td><td>${chip(b[6])}${b[6] == 'Pending' ? ` <button class="btn alt sm" data-pay="${esc(b[0])}">Mark paid</button>` : ''}${b[7].voucher_url ? ` <a class="btn alt sm" href="${esc(b[7].voucher_url)}">Voucher</a>` : ''}</td></tr>`).join('')}</table></div></section>
<section class="panel"><div class="ph"><h2>Spending by category</h2></div><div class="bars">${Object.entries(cats).map(([k, v]) => `<div class="bar"><span>${esc(k)}</span><i data-w="${v / cm * 100}%"></i><b>RM${v.toLocaleString()}</b></div>`).join('')}</div></section></div>
${commitmentsView()}
<section class="panel" style="margin-top:20px"><details><summary><span>Suppliers</span> (${S.suppliers.length})</summary>
  ${supplierTable()}</details></section>`;
    },
    reports: reportsView,
    preferences: () => `<div class="ph"><h1>Settings</h1><button id="save-workspace" class="btn" data-act="settings">Save settings</button></div>
      <div class="grid2"><section class="panel"><h2>Theme</h2>
        ${Object.entries(THEMES).map(([k, [name, colour]]) => `<div class="row"><span><i class="dot" style="background:${colour}"></i> ${t(name)}</span>
          ${document.documentElement.dataset.theme === k ? '<span class="chip">Active</span>' : `<button class="btn alt" data-theme="${esc(k)}">${t('Use theme')}</button>`}</div>`).join('')}</section>
        <section class="panel"><h2>Mosque logo</h2><div class="row"><img data-i="mosque" alt="" width="64" height="64">
          <span><label class="btn up" style="display:inline-block;margin:0">Change logo<input class="vh" id="logoIn" type="file" accept="image/*"></label>
          <button class="btn alt" data-logo="reset">Reset logo</button></span></div>
          <label>Default language<select id="default-language"><option value="ms" ${S.settingsLanguage === 'ms' ? 'selected' : ''}>Bahasa Melayu</option><option value="en" ${S.settingsLanguage === 'en' ? 'selected' : ''}>English</option></select></label></section>
        <section class="panel"><h2>Data backup</h2>
          <form style="margin-top:12px" method="post" action="${esc($('meta[name=backup-url]').content)}">
            <input type="hidden" name="_token" value="${esc(csrf)}"><button class="btn alt" type="submit">Download backup</button>
          </form></section>
        <section class="panel"><h2>Accounting</h2>
          <p><a href="/admin/settings/ai">AI connection</a></p>
          <p><a href="/admin/bank-accounts">Bank accounts</a> · <a href="/admin/settings/statement-signatures">Statement signatures</a></p>
          <p><a href="/admin/accounts">Chart of accounts</a> · <a href="/admin/journal#manual-entry">Manual journal entry</a></p>
          <label>Monthly purchase budget (MYR)<input id="budgetIn" type="number" step="0.01" min="0" value="${S.budget}"></label></section>
      </div>${setDocs()}`

};

function seriesFor(range) {
    const end = new Date(S.today + 'T12:00:00'), long = range === '1Y', weekly = range === '6M';
    const count = long ? 12 : weekly ? 26 : Number(range);
    const formatter = new Intl.DateTimeFormat(LANG === 'ms' ? 'ms-MY' : 'en-MY', {
        month: 'short', day: long ? undefined : 'numeric',
    });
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
        const text = formatter.format(start);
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
    const hash = location.hash.slice(1).split('?')[0];
    const page = ({ receipts: 'income', 'transactions-receipts': 'income', vouchers: 'expenses' })[hash] ?? hash;
    const mobile = document.documentElement.dataset.workspaceView === 'mobile';
    const v = Object.hasOwn(V, page) || (mobile && Object.hasOwn(mobileViews, page))
        ? page : mobile ? 'launcher' : 'overview';
    const navPage = v;
    const menuLink = $('#mobile-menu-link');
    if (menuLink) menuLink.hidden = v === 'launcher';
    for (const link of document.querySelectorAll('#nav [data-nav]')) {
        const selected = link.dataset.nav === navPage;
        link.classList.toggle('on', selected);
        if (selected) link.setAttribute('aria-current', 'page');
        else link.removeAttribute('aria-current');
    }
    $('#crumb').textContent = document.querySelector(`#nav [data-nav="${navPage}"]`)?.dataset.label ?? 'Overview';
    const view = mobile && Object.hasOwn(mobileViews, v) ? mobileViews[v] : V[v];
    if (v !== 'transactions' || !$('#transactions-panel')) $('#view').innerHTML = view();
    if (v === 'transactions') updateTransactionsView();
    $('.site-credit').classList.toggle('no-print', v !== 'reports');
    chart();
    if (v === 'reports') loadReport();
    if (v === 'transactions') loadTransactions();
    tr($('.app'));
    cardify();
    paint();
    requestAnimationFrame(() => document.querySelectorAll('.bar i').forEach(b => b.style.width = b.dataset.w));
    setMenuOpen(false);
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

