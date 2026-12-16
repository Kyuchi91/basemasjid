/* config.js — App constants: themes, navigation, sample series, financial settings, statutory payroll rates. */

const THEMES = { sakura: ['Emerald', '#b69353'], forest: ['Olive', '#c7ce93'], sunset: ['Sandstone', '#9a6036'], violet: ['Midnight', '#e2bd76'] };

const TRANSACTIONS_URL = '/admin/transactions';
const MONTHLY_STATEMENT_URL = '/admin/reports/monthly-statement';
const FRIDAY_STATEMENT_URL = '/admin/reports/friday-collections';

const NAV = [['overview', 'home', 'Overview'], ['income', 'coins', 'Income'], ['expenses', 'package', 'Expenses'],
    ['transactions', 'dollar', 'Transactions', TRANSACTIONS_URL], ['reports', 'reports', 'Reports'], ['preferences', 'settings', 'Settings']];

const MON = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

const MN = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

const PAY = { ceil: 6000, epfEe: .11, socEr: .0175, socEe: .005, eis: .002 }, epfEr = g => g <= 5000 ? .13 : .12, cr = x => Math.ceil(Math.round(x * 100) / 100), r2 = x => Math.round(x * 100) / 100;

const WD = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

