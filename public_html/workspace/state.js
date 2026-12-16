const templateDefaults = days => ({
    style: 'band', accent: '#f5a30b', logo: true, bank: true, disc: true, myi: true,
    comp: true, days, sst: 0, terms: ''
});
const S = {
    range: '30', show: { rev: 1, cost: 1 }, staff: [], days: [], suppliers: [], categories: [], receipts: [], commitments: [], txs: [], cust: [], prod: [], buy: [],
    sales: [], chartData: [], pm: '', rp: { k: 'm', v: '' }, budget: 15000,
    co: { name: 'Base Masjid', tag: '', reg: '', tin: '', sst: '', addr: '', phone: '', email: '', web: '', bank: '', acc: '', accn: '' },
    tpl: { q: templateDefaults(14), i: templateDefaults(7) }, pk: 'q', filter: 'All',
    notify: { email: true, push: true }, today: '', first: '', report: null, defaultLang: 'ms', settingsLanguage: 'ms',
    paymentQr: null, paymentQrDraft: null,
    receiptPrintLogo: null, receiptPrintLogoDraft: null,
    receiptPaperWidth: '80', receiptPaperWidthDraft: '80',
    receiptQueueEnabled: false, receiptQueueEnabledDraft: false
};

let LANG = S.defaultLang;
