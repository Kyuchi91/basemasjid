/* config.js — App constants: themes, navigation, sample series, financial settings, statutory payroll rates. */

const THEMES = { sakura: ['Emerald', '#b69353'], forest: ['Olive', '#c7ce93'], sunset: ['Sandstone', '#9a6036'], violet: ['Midnight', '#e2bd76'], apricot: ['Apricot', '#f3c09c'] };

const TRANSACTIONS_URL = '/admin/transactions';
const MONTHLY_STATEMENT_URL = '/admin/reports/monthly-statement';
const ANNUAL_STATEMENT_URL = '/admin/reports/annual-statement';
const INCOME_STATEMENT_URL = '/admin/reports/income-statement';
const EXPENSE_STATEMENT_URL = '/admin/reports/expense-statement';
const FRIDAY_STATEMENT_URL = '/admin/reports/friday-collections';

const MON = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

const MN = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

const PAY = { ceil: 6000, epfEe: .11, socEr: .0175, socEe: .005, eis: .002 }, epfEr = g => g <= 5000 ? .13 : .12, cr = x => Math.ceil(Math.round(x * 100) / 100), r2 = x => Math.round(x * 100) / 100;

const WD = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

