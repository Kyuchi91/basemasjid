/* config.js — App constants: themes, navigation, sample series, financial settings, statutory payroll rates. */

const THEMES = { sakura: ['Sakura', '#f08c80'], forest: ['Forest', '#a2e6b3'], sunset: ['Sunset', '#d0603f'], violet: ['Violet', '#9380e0'] };

const NAV = [['overview', 'home', 'Overview'], ['stall-pos', 'product-tag', 'Stall POS', '/pos'], ['customers', 'customers', 'Customers'], ['orders', 'package', 'Orders'], ['transactions', 'dollar', 'Transactions'], ['purchases', 'coins', 'Purchases'], ['payroll', 'avatar-noah', 'Salary & Wages'], ['products', 'product-tag', 'Products'], ['reports', 'reports', 'Reports'], ['preferences', 'settings', 'Settings']];

const MON = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

const MN = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

const PAY = { ceil: 6000, epfEe: .11, socEr: .0175, socEe: .005, eis: .002 }, epfEr = g => g <= 5000 ? .13 : .12, cr = x => Math.ceil(Math.round(x * 100) / 100), r2 = x => Math.round(x * 100) / 100;

const WD = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

