const dataUrl = $('meta[name=workspace-url]').content;
const csrf = $('meta[name=csrf-token]').content;
const loginUrl = $('meta[name=login-url]').content;
const workspaceUrl = dataUrl.replace(/\/data$/, '');
let workspaceReady = false;

async function requestWorkspace(path, body) {
    const options = { headers: { Accept: 'application/json' }, cache: 'no-store' };
    if (body !== undefined) {
        options.method = 'POST';
        options.headers['Content-Type'] = 'application/json';
        options.headers['X-CSRF-TOKEN'] = csrf;
        options.body = JSON.stringify(body);
    }
    const response = await fetch(path, options);
    if (response.status === 401 || response.status === 419) {
        location.assign(loginUrl);
        throw new Error('Please sign in again.');
    }
    if (!response.ok) {
        const failure = await response.json().catch(() => ({}));
        if (response.status === 503 && failure.code === 'WORKSPACE_MIGRATION_PENDING') {
            throw new Error('The workspace database update is pending. Run the database migrations, then retry.');
        }
        if (response.status === 422 && failure.message) throw new Error(failure.message);
        throw new Error(`The server could not complete the request (HTTP ${response.status}).`);
    }
    return response.json();
}

const displayDate = (value, locale = LANG === 'ms' ? 'ms-MY' : 'en-MY') => new Date(value + 'T12:00:00').toLocaleDateString(locale, {
    year: 'numeric', month: 'short', day: 'numeric'
});
const dateKey = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
const monthEnd = m => {
    const [year, month] = m.split('-').map(Number);
    return dateKey(new Date(year, month, 0));
};
const monthLabel = m => `${MN[Number(m.slice(5)) - 1]} ${m.slice(0, 4)}`;
const at = id => document.getElementById(id).value.trim();

function periods() {
    const end = new Date(S.today.slice(0, 7) + '-01T12:00:00');
    const floor = new Date(S.first.slice(0, 7) + '-01T12:00:00');
    const results = [];
    for (const current = new Date(end); current >= floor; current.setMonth(current.getMonth() - 1)) {
        results.push(dateKey(current).slice(0, 7));
    }
    return results;
}

async function loadWorkspace(initial = false) {
    const data = await requestWorkspace(dataUrl);
    S.today = data.today;
    S.transactions = null;
    S.first = data.first;
    S.txs = data.orders.map(o => [o.number, o.party, displayDate(o.day), o.amount, o.paid ? 'Paid' : 'Pending', o.items.map(i => i.name + ' ×' + i.quantity).join(', '), o]);
    S.sales = data.orders.filter(o => o.kind !== 'quotation');
    S.cust = data.customers.map(c => [c.name, c.email || '—', c.count, c.spent, c.avatar || '', c.phone, c.address, c.brn, c.tin]);
    S.prod = data.products.map(p => [p.name, p.price, p.stock, '🌱', p.image, p.description, p.id, p.track_stock, p.pos_variable_price]);
    S.categories = data.categories;
    S.receipts = data.receipts;
    S.expenses = data.expenses ?? [];
    S.fridayCollectionAccount = data.fridayCollectionAccount ?? null;
    S.treasuryAccounts = data.treasuryAccounts ?? [];
    S.treasuryCategories = data.treasuryCategories ?? [];
    S.bankAccounts = data.bankAccounts ?? [];
    S.commitments = data.commitments;
    S.suppliers = data.suppliers;
    S.buy = data.purchases.map(p => ['PO-' + p.id, p.supplier, p.items, p.category, displayDate(p.day), p.amount, p.paid ? 'Paid' : 'Pending', p]);
    S.chartData = data.chart;

    if (initial) {
        const settings = data.settings;
        S.rp.v = S.today.slice(0, 7);
        S.co = { ...S.co, ...settings.co };
        for (const kind of ['q', 'i']) Object.assign(S.tpl[kind], settings.tpl?.[kind]);
        Object.assign(S.notify, settings.notify);
        S.budget = Number(settings.budget ?? S.budget);
        LOGO = settings.logo || null;
        S.paymentQr = S.paymentQrDraft = settings.payment_qr || null;
        S.receiptPrintLogo = S.receiptPrintLogoDraft = settings.receipt_print_logo || null;
        setTheme(THEMES[settings.theme] ? settings.theme : 'sakura');
        S.defaultLang = settings.lang === 'en' ? 'en' : 'ms';
        S.settingsLanguage = S.defaultLang;
        S.receiptPaperWidth = S.receiptPaperWidthDraft = settings.receipt_paper_width === '58' ? '58' : '80';
        setLang(S.defaultLang, true);
    }
}

async function saveRecord(operation, body, message) {
    const result = await requestWorkspace(workspaceUrl + '/' + operation, body);
    S.report = null;
    await loadWorkspace();
    render();
    toast(message);
    return result;
}

function postRecord(operation, payload, message) {
    return saveRecord(operation, payload, message).catch(error => {
        toast(error.message);
        render();
    });
}

async function saveSettings() {
    const button = $('#save-workspace');
    const language = $('#default-language').value;
    const paymentQr = S.paymentQrDraft;
    const receiptPrintLogo = S.receiptPrintLogoDraft;
    const receiptPaperWidth = S.receiptPaperWidthDraft;
    setButtonBusy(button, true);
    try {
        await requestWorkspace(workspaceUrl + '/settings', {
            theme: document.documentElement.dataset.theme, lang: language, logo: LOGO, payment_qr: paymentQr,
            receipt_print_logo: receiptPrintLogo,
            receipt_paper_width: receiptPaperWidth,
            budget: String(S.budget), co: S.co, tpl: S.tpl, notify: S.notify
        });
        S.paymentQr = paymentQr;
        S.receiptPrintLogo = receiptPrintLogo;
        S.receiptPaperWidth = receiptPaperWidth;
        if (language !== S.defaultLang) {
            S.defaultLang = language;
            setLang(language);
        }
        toast('Settings saved.');
    } catch (error) {
        toast(error.message);
    } finally {
        setButtonBusy(button, false);
    }
}

function selectLinkedAnnualReport() {
    const [view, query] = location.hash.slice(1).split('?');
    if (view !== 'reports' || !query) return;
    const year = new URLSearchParams(query).get('year') ?? '';
    if (/^(?!0000)[0-9]{4}$/.test(year)) S.rp = { k: 'y', v: year };
}

function reportBounds() {
    const p = S.rp;
    if (p.k === 'd') return [p.v, p.v];
    return p.k === 'm' ? [p.v + '-01', monthEnd(p.v)] : [p.v + '-01-01', p.v + '-12-31'];
}

let reportLoading;
async function loadReport() {
    const [from, to] = reportBounds();
    const key = from + to;
    if (S.report?.key === key || reportLoading === key) return;
    reportLoading = key;
    try {
        const rows = await requestWorkspace(workspaceUrl + '/report?' + new URLSearchParams({ from, to }));
        if (reportBounds().join('') !== key) return;
        S.report = { key, rows, from, to };
    } catch (error) {
        if (reportBounds().join('') !== key) return;
        S.report = { key, error: error.message };
    } finally {
        if (reportLoading === key) reportLoading = null;
    }
    if (location.hash.slice(1).split('?')[0] === 'reports') render();
}


function transactionFilters() {
    const query = new URLSearchParams(location.hash.split('?')[1] ?? '');
    const selected = query.get('month') ?? '';
    const month = /^(?!0000)\d{4}-(?:0[1-9]|1[0-2])$/.test(selected) ? selected : S.today.slice(0, 7);
    const requestedPage = Number(query.get('page'));
    const page = Number.isSafeInteger(requestedPage) && requestedPage > 0 ? requestedPage : 1;
    const tab = query.get('tab') === 'yearly' ? 'yearly' : 'monthly';
    const selectedYear = query.get('year') ?? '';
    const year = /^(?!0000)\d{4}$/.test(selectedYear) ? selectedYear : '';
    return { month, page, tab, year };
}

function monthlyTransactionQuery({ month, page }) {
    return new URLSearchParams({ month, page }).toString();
}

function transactionHash({ month, page, tab, year }) {
    const query = new URLSearchParams(monthlyTransactionQuery({ month, page }));
    if (tab === 'yearly') query.set('tab', tab);
    if (year) query.set('year', year);
    return '#transactions?' + query;
}

async function loadTransactions() {
    const filters = transactionFilters();
    if (filters.tab !== 'monthly') return;
    const query = monthlyTransactionQuery(filters);
    if (S.transactions?.query === query) return;
    const record = { query };
    S.transactions = record;
    try {
        record.result = await requestWorkspace(TRANSACTIONS_URL + '?' + query);
    } catch (error) {
        record.error = error.message;
    }
    const current = transactionFilters();
    if (S.transactions === record && location.hash.slice(1).split('?')[0] === 'transactions'
        && current.tab === 'monthly' && monthlyTransactionQuery(current) === query) render();
}
