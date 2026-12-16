/* utils.js — Small helpers: DOM query, money/escape/number formatting, series generator. */

const $ = s => document.querySelector(s);

const findCustomer = name => S.cust.find(customer => customer[0].toLowerCase() === name.toLowerCase());

const money = n => 'RM' + Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

const ini = n => n.split(' ').map(w => w[0]).join('').slice(0, 2).toUpperCase();

const esc = v => String(v == null ? '' : v).replace(/[&<>"]/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[m]));

const fx = n => Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }), lum = h => { const n = parseInt(h.slice(1), 16); return (.299 * (n >> 16 & 255) + .587 * (n >> 8 & 255) + .114 * (n & 255)) / 255; };

