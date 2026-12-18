/* i18n.js — English / Bahasa Melayu: dictionary MS, month names, regex rules, t() translate, tr() DOM translator, setLang(). */

const MS = { 'Tagline': 'Slogan', 'Business registration no. (BRN)': 'No. pendaftaran perniagaan (BRN)', 'Tax Identification Number (TIN)': 'Nombor Pengenalan Cukai (TIN)', 'SST registration / status': 'Pendaftaran SST / status', 'Website': 'Laman web', 'e.g. Bonsai & Garden Supplies': 'cth. Bonsai & Bekalan Taman', 'e.g. base.com': 'cth. base.com', 'Band': 'Jalur', 'Line': 'Garisan', 'Banner': 'Sepanduk', 'Show payment account': 'Papar akaun pembayaran', 'Show discount line': 'Papar baris diskaun', 'Show MyInvois line': 'Papar baris MyInvois', 'Show computer-generated line': 'Papar baris dijana komputer', 'Valid for (days)': 'Sah selama (hari)', 'Payment due in (days)': 'Bayaran perlu dibuat dalam (hari)', 'SST rate (%)': 'Kadar SST (%)', 'Added on top of the order amount. Leave 0 if not applicable.': 'Ditambah pada jumlah pesanan. Biarkan 0 jika tidak berkenaan.', 'Payment terms': 'Terma pembayaran', 'One point per line. Use {no} for the document number.': 'Satu perkara setiap baris. Guna {no} untuk nombor dokumen.', 'BRN (optional)': 'BRN (pilihan)', 'TIN (optional)': 'TIN (pilihan)', 'Description (optional)': 'Perihal (pilihan)', 'e.g. Starter kit with pot and soil': 'cth. Set permulaan dengan pasu dan tanah', 'Quotation Number': 'Nombor Sebut Harga', 'Invoice Number': 'Nombor Invois', 'Quotation Date': 'Tarikh Sebut Harga', 'Invoice Date': 'Tarikh Invois', 'Valid Until': 'Sah Sehingga', 'Due Date': 'Tarikh Akhir Bayaran', 'Quotation Ref': 'Rujukan Sebut Harga', 'Grand Total (MYR)': 'Jumlah Keseluruhan (MYR)', 'Amount Due (MYR)': 'Jumlah Perlu Dibayar (MYR)', 'Product': 'Produk', 'Quantity': 'Kuantiti', 'Unit Price (RM)': 'Harga Seunit (RM)', 'Amount (RM)': 'Jumlah (RM)', 'Discount': 'Diskaun', 'Not applicable': 'Tidak berkenaan', 'Amount Paid': 'Jumlah Dibayar', 'BALANCE DUE (MYR)': 'BAKI PERLU DIBAYAR (MYR)', 'Payment Terms': 'Terma Pembayaran', 'Payment Account': 'Akaun Pembayaran', 'MyInvois': 'MyInvois', 'This is a computer-generated document.': 'Dokumen ini dijana oleh komputer.', 'Email': 'E-mel', 'Company information': 'Maklumat syarikat', 'Shown on your quotations and invoices.': 'Dipaparkan pada sebut harga dan invois anda.', 'Company name': 'Nama syarikat', 'Registration no. (SSM)': 'No. pendaftaran (SSM)', 'Address': 'Alamat', 'Phone': 'Telefon', 'SST registration no. (optional)': 'No. pendaftaran SST (pilihan)', 'Bank name': 'Nama bank', 'Account number': 'Nombor akaun', 'Account name': 'Nama akaun', 'Invoice & quotation template': 'Templat invois & sebut harga', 'Choose a layout, colour and what to show on your documents.': 'Pilih reka letak, warna dan apa yang dipaparkan pada dokumen anda.', 'Classic': 'Klasik', 'Modern': 'Moden', 'Minimal': 'Minimal', 'Colour': 'Warna', 'Show logo': 'Papar logo', 'Show bank details': 'Papar butiran bank', 'Footer note': 'Nota kaki', 'Preview': 'Pratonton', 'Invoice': 'Invois', 'View': 'Lihat', 'Close': 'Tutup', 'QUOTATION': 'SEBUT HARGA', 'INVOICE': 'INVOIS', 'Reg. no.': 'No. pendaftaran', 'SST reg. no.': 'No. pendaftaran SST', 'No.': 'No.', 'Valid until': 'Sah sehingga', 'Due date': 'Tarikh akhir bayaran', 'Bill to': 'Kepada', 'Description': 'Perihal', 'Qty': 'Kuan.', 'Unit price': 'Harga seunit', 'Subtotal': 'Jumlah kecil', 'Adjustment': 'Pelarasan', 'Payment details': 'Butiran pembayaran', 'Bank': 'Bank', 'Account no.': 'No. akaun', 'Goods and services': 'Barangan dan perkhidmatan', 'e.g. Masjid Al-Hidayah': 'cth. Masjid Al-Hidayah', 'e.g. 202401012345 (1234567-A)': 'cth. 202401012345 (1234567-A)', 'Street, postcode, city': 'Jalan, poskod, bandar', 'e.g. 05-123 4567': 'cth. 05-123 4567', 'e.g. hello@base.com': 'cth. hello@base.com', 'e.g. Maybank': 'cth. Maybank', 'Product image': 'Imej produk', 'Choose image': 'Pilih imej', 'Add day': 'Tambah hari', 'EPF / SOCSO / EIS': 'KWSP / PERKESO / SIP', 'Apply EPF, SOCSO and EIS': 'Guna KWSP, PERKESO dan SIP', 'Pick a date and an amount': 'Pilih tarikh dan jumlah', 'Date is outside the available months': 'Tarikh di luar bulan yang tersedia', 'Already recorded for that date': 'Sudah direkodkan untuk tarikh itu', 'Work day added': 'Hari bekerja ditambah', 'Pay type': 'Jenis bayaran', 'Monthly salary': 'Gaji bulanan', 'Daily wage': 'Upah harian', 'Salary or daily rate (MYR)': 'Gaji atau kadar harian (MYR)', 'Include EPF, SOCSO and EIS': 'Masukkan KWSP, PERKESO dan SIP', 'Employee already exists': 'Pekerja sudah wujud', 'Work day removed': 'Hari bekerja dibuang', 'Days': 'Hari', 'days': 'hari', 'day': 'hari', 'Gross pay': 'Gaji kasar', 'No contributions': 'Tiada caruman', 'Tap the days worked': 'Ketuk hari bekerja', 'Daily records': 'Rekod harian', 'No work days recorded for this month. Pick a date above to add one.': 'Tiada hari bekerja direkodkan bulan ini. Pilih tarikh di atas untuk menambah.', 'Mon': 'Isn', 'Tue': 'Sel', 'Wed': 'Rab', 'Thu': 'Kha', 'Fri': 'Jum', 'Sat': 'Sab', 'Sun': 'Ahd', 'Salary & Wages': 'Gaji & Upah', 'Add employee': 'Tambah pekerja', 'New employee': 'Pekerja baharu', 'Position': 'Jawatan', 'Monthly salary (MYR)': 'Gaji bulanan (MYR)', 'Employee': 'Pekerja', 'Gross salary': 'Gaji kasar', 'Deductions': 'Potongan', 'Net pay': 'Gaji bersih', 'Employer contributions': 'Caruman majikan', 'Total cost': 'Jumlah kos', 'Gross salaries': 'Gaji kasar', 'Total payroll cost': 'Jumlah kos gaji', 'Contributions summary': 'Ringkasan caruman', 'Employee share': 'Bahagian pekerja', 'Employer share': 'Bahagian majikan', 'Remove': 'Buang', 'EPF, SOCSO and EIS (employer)': 'KWSP, PERKESO dan SIP (majikan)', 'Employee added': 'Pekerja ditambah', 'Employee removed': 'Pekerja dibuang', 'Enter a name and a salary': 'Masukkan nama dan gaji', 'e.g. Siti Nur': 'cth. Siti Nur', 'e.g. Sales assistant': 'cth. Pembantu jualan', 'Estimates for Malaysian citizens under 60: EPF 11% from the employee and 13% from the employer (12% above RM5,000); SOCSO 0.5% employee and 1.75% employer; EIS 0.2% each; SOCSO and EIS stop at a RM6,000 wage ceiling. EPF and SOCSO publish contribution tables by wage band, so the exact ringgit amounts can differ slightly. The SKBBK (Lindung 24 Jam) deduction of 0.75% from employees, which started in June 2026, is not included. Please confirm with your payroll provider or accountant.': 'Anggaran untuk warganegara Malaysia di bawah 60 tahun: KWSP 11% daripada pekerja dan 13% daripada majikan (12% jika melebihi RM5,000); PERKESO 0.5% pekerja dan 1.75% majikan; SIP 0.2% setiap pihak; PERKESO dan SIP dihadkan pada siling gaji RM6,000. KWSP dan PERKESO menerbitkan jadual caruman mengikut kelas gaji, jadi jumlah sebenar dalam ringgit boleh berbeza sedikit. Potongan SKBBK (Lindung 24 Jam) sebanyak 0.75% daripada pekerja, yang bermula pada Jun 2026, tidak dimasukkan. Sila sahkan dengan penyedia gaji atau akauntan anda.', 'Period': 'Tempoh', 'Monthly': 'Bulanan', 'Yearly': 'Tahunan', 'Monthly Report': 'Laporan Bulanan', 'Yearly Report': 'Laporan Tahunan', 'Print / Save PDF': 'Cetak / Simpan PDF', 'Amounts in Ringgit Malaysia (RM)': 'Jumlah dalam Ringgit Malaysia (RM)', 'Period': 'Tempoh', 'Income Statement': 'Penyata Pendapatan', 'Statement of Financial Position': 'Penyata Kedudukan Kewangan', 'For the month ended 31 January 2025': 'Bagi bulan berakhir 31 Januari 2025', 'As at 31 January 2025': 'Pada 31 Januari 2025', 'Cost of sales': 'Kos jualan', 'Gross profit': 'Untung kasar', 'Operating expenses': 'Perbelanjaan operasi', 'Salaries and wages': 'Gaji dan upah', 'Rent': 'Sewa', 'Utilities': 'Utiliti', 'Other expenses': 'Perbelanjaan lain', 'Total operating expenses': 'Jumlah perbelanjaan operasi', 'Profit before tax': 'Untung sebelum cukai', 'Income tax expense (estimated at 15%)': 'Perbelanjaan cukai pendapatan (anggaran 15%)', 'Net profit for the period': 'Untung bersih bagi tempoh', 'Non-current assets': 'Aset bukan semasa', 'Equipment': 'Peralatan', 'Current assets': 'Aset semasa', 'Inventories': 'Inventori', 'Trade receivables': 'Penghutang perdagangan', 'Cash and bank balances': 'Wang tunai dan baki bank', 'Total assets': 'Jumlah aset', 'Current liabilities': 'Liabiliti semasa', 'Trade payables': 'Pemiutang perdagangan', 'Tax payable': 'Cukai kena dibayar', 'Total liabilities': 'Jumlah liabiliti', 'Equity': 'Ekuiti', 'Share capital': 'Modal saham', 'Retained earnings': 'Pendapatan tertahan', 'Total equity': 'Jumlah ekuiti', 'Total equity and liabilities': 'Jumlah ekuiti dan liabiliti', 'Presented in Ringgit Malaysia (RM) on an accrual basis, using the statement layout of the Malaysian Private Entities Reporting Standard (MPERS). These are unaudited management figures: purchases are treated as cost of sales, and the 15% tax is an estimate based on the SME rate for the first RM150,000 of chargeable income. Please confirm with your accountant before filing with SSM or LHDN.': 'Dibentangkan dalam Ringgit Malaysia (RM) atas asas akruan, menggunakan susun atur penyata Piawaian Pelaporan Entiti Swasta Malaysia (MPERS). Angka ini ialah angka pengurusan yang belum diaudit: pembelian dianggap sebagai kos jualan, dan cukai 15% ialah anggaran berdasarkan kadar PKS bagi RM150,000 pertama pendapatan bercukai. Sila sahkan dengan akauntan anda sebelum memfailkan kepada SSM atau LHDN.', 'Contact': 'Telefon', 'Contact number': 'No. telefon', 'e.g. 012-345 6789': 'cth. 012-345 6789', 'Enter a valid contact number': 'Masukkan nombor telefon yang sah', 'New customer': 'Pelanggan baharu', 'Add customer': 'Tambah pelanggan', 'Avatar': 'Avatar', 'Cat': 'Kucing', 'Bonsai': 'Bonsai', 'Initials': 'Inisial', 'e.g. maya@mail.com': 'cth. maya@mail.com', 'Enter a customer name': 'Masukkan nama pelanggan', 'Customer already exists': 'Pelanggan sudah wujud', 'Enter a valid email': 'Masukkan e-mel yang sah', 'Customer added': 'Pelanggan ditambah', 'Items': 'Item', 'Item name': 'Nama item', 'Total amount (MYR)': 'Jumlah keseluruhan (MYR)', 'Add at least one item': 'Tambah sekurang-kurangnya satu item', 'Select product': 'Pilih produk', 'Product': 'Produk', 'Quantity': 'Kuantiti', 'Remove item': 'Buang item', '+ Add item': '+ Tambah item', 'Total': 'Jumlah', 'Select or type a customer': 'Pilih atau taip pelanggan', 'Enter a customer': 'Masukkan pelanggan', 'Add at least one product': 'Tambah sekurang-kurangnya satu produk', 'Purchases': 'Pembelian', 'Purchase': 'Pembelian', 'Supplier': 'Pembekal', 'Category': 'Kategori', 'Spent this month': 'Belanja bulan ini', 'Budget left': 'Baki bajet', 'Unpaid bills': 'Bil belum dibayar', 'Monthly budget': 'Bajet bulanan', 'Within budget': 'Dalam bajet', 'Near the limit': 'Hampir had', 'Over budget': 'Melebihi bajet', 'Spending by category': 'Belanja mengikut kategori', 'Mark paid': 'Tandakan dibayar', 'Add purchase': 'Tambah pembelian', 'New purchase': 'Pembelian baharu', 'Packaging': 'Pembungkusan', 'Active': 'Aktif', 'Logo': 'Logo', 'Change logo': 'Tukar logo', 'Reset logo': 'Set semula logo', 'Upload an image to replace the castle in the sidebar.': 'Muat naik imej untuk menggantikan istana di bar sisi.', 'Purchase budget': 'Bajet pembelian', 'Set a monthly limit. Purchases shows when you are near it.': 'Tetapkan had bulanan. Pembelian akan menunjukkan apabila hampir had.', 'Monthly purchase budget (MYR)': 'Bajet pembelian bulanan (MYR)', 'e.g. Green Leaf Nursery': 'cth. Green Leaf Nursery', 'e.g. Bonsai stock': 'cth. Stok bonsai', 'Enter a supplier and an amount': 'Masukkan pembekal dan jumlah', 'Purchase added': 'Pembelian ditambah', 'Purchase marked as paid': 'Pembelian ditandakan dibayar', 'Logo updated': 'Logo dikemas kini', 'Logo reset': 'Logo ditetapkan semula', 'Please choose an image file': 'Sila pilih fail imej', 'Budget saved': 'Bajet disimpan', 'Revenue vs Costs': 'Pendapatan vs Kos', 'Costs': 'Kos', 'Profit': 'Untung', '6M': '6B', '1Y': '1T', 'Mar': 'Mac', 'May': 'Mei', 'Aug': 'Ogo', 'Oct': 'Okt', 'Dec': 'Dis', 'Revenue trend chart': 'Carta trend pendapatan', 'Revenue Trend': 'Trend Pendapatan', 'Transactions': 'Transaksi', 'Quick actions': 'Tindakan pantas', 'Quotation': 'Sebut Harga', 'View all transactions': 'Lihat semua transaksi', 'Overview': 'Gambaran Keseluruhan', 'Customers': 'Pelanggan', 'Orders': 'Pesanan', 'Products': 'Produk', 'Reports': 'Laporan', 'Settings': 'Tetapan', 'Dashboard': 'Papan Pemuka', 'Grow a little every day': 'Berkembang sedikit demi sedikit setiap hari', 'Here’s how your business is doing today.': 'Beginilah prestasi perniagaan anda hari ini.', '＋ Quotation': '＋ Sebut Harga', 'Revenue': 'Pendapatan', '📊 Revenue Trend': '📊 Trend Pendapatan', '7D': '7H', '14D': '14H', '30D': '30H', '📦 Transactions': '📦 Transaksi', 'View all transactions →': 'Lihat semua transaksi →', 'Transaction': 'Transaksi', 'Customer': 'Pelanggan', 'Date': 'Tarikh', 'Amount': 'Jumlah', '⚡ Quick actions': '⚡ Tindakan pantas', 'Add product': 'Tambah produk', 'View reports': 'Lihat laporan', '✓ Paid': '✓ Dibayar', '◷ Pending': '◷ Menunggu', 'Paid': 'Dibayar', 'Pending': 'Menunggu', 'All': 'Semua', 'No transactions yet. Create a quotation to get started.': 'Belum ada transaksi. Cipta sebut harga untuk bermula.', 'Name': 'Nama', 'Email': 'E-mel', 'Total spent': 'Jumlah belanja', '＋ Add product': '＋ Tambah produk', 'Out of stock': 'Habis stok', 'Revenue by category': 'Pendapatan mengikut kategori', 'January': 'Januari', 'Plants': 'Tumbuhan', 'Pots': 'Pasu', 'Tools': 'Alatan', 'Gifts': 'Hadiah', 'Books': 'Buku', 'Theme': 'Tema', 'Pick the look that suits your shop. Saved on this device.': 'Pilih gaya yang sesuai dengan kedai anda. Disimpan pada peranti ini.', 'Notifications': 'Notifikasi', 'Email me new orders': 'E-mel saya pesanan baharu', 'Push alerts': 'Pemberitahuan segera', 'New quotation': 'Sebut harga baharu', 'Amount (MYR)': 'Jumlah (MYR)', 'Price (MYR)': 'Harga (MYR)', 'Stock': 'Stok', 'Create quotation': 'Cipta sebut harga', 'Cancel': 'Batal', 'e.g. Maya Lopez': 'cth. Maya Lopez', 'e.g. Juniper bonsai': 'cth. Bonsai juniper', 'Search customers, transactions, products…': 'Cari pelanggan, transaksi, produk…', 'Open menu': 'Buka menu', 'Search': 'Cari', 'Color theme': 'Tema warna', 'Language': 'Bahasa', 'Enter a customer and an amount': 'Masukkan pelanggan dan jumlah', 'Enter a name and a price': 'Masukkan nama dan harga', 'Quotation created': 'Sebut harga dicipta', 'Product added': 'Produk ditambah', 'You’re all caught up': 'Tiada notifikasi baharu' };

Object.assign(MS, {
    'No expenses yet.': 'Belum ada perbelanjaan.',
    'Assets': 'Aset', 'Liabilities': 'Liabiliti', 'Cumulative earnings': 'Lebihan terkumpul',
    'Net profit / (loss)': 'Lebihan / (Kurangan)', 'No revenue posted in this period.': 'Tiada pendapatan direkodkan bagi tempoh ini.',
    'Enter a valid year.': 'Masukkan tahun yang sah.', 'Choose a valid month.': 'Pilih bulan yang sah.',
    'New receipt': 'Resit baharu', 'New cash voucher': 'Baucar tunai baharu', 'Payment vouchers': 'Baucar Bayaran',
    'Voucher': 'Baucar', 'Recipient': 'Penerima', 'Find voucher': 'Cari baucar', 'View vouchers': 'Lihat baucar',
    'No matching vouchers.': 'Tiada baucar yang sepadan.', 'No matching receipts.': 'Tiada resit yang sepadan.',
    'Save voucher': 'Simpan baucar', 'Save receipt': 'Simpan resit', 'Voucher saved.': 'Baucar disimpan.',
    'Receipt saved.': 'Resit disimpan.', 'View receipts': 'Lihat resit', 'Recent receipts': 'Resit terkini',
    'No receipts yet.': 'Belum ada resit.', 'Payment receipt': 'Resit Terimaan', 'Description': 'Butiran',
    'Treasurer overview': 'Ringkasan Bendahari', 'Mosque logo': 'Logo masjid', 'Mosque details': 'Maklumat masjid',
    'Mosque or surau name': 'Nama masjid atau surau', 'Shown on receipts and payment vouchers.': 'Dipaparkan pada resit dan baucar bayaran.',
    'Registration number (optional)': 'Nombor pendaftaran (pilihan)', 'Use theme': 'Guna tema',
    'Emerald': 'Zamrud', 'Olive': 'Zaitun', 'Sandstone': 'Batu Pasir', 'Midnight': 'Biru Malam', 'Apricot': 'Jingga Lembut',
    'e.g. Masjid Al-Hidayah': 'cth. Masjid Al-Hidayah',

    'Mobile view': 'Paparan mudah alih', 'Full view': 'Paparan penuh', 'Main menu': 'Menu utama',
    'Suppliers': 'Pembekal', 'No invoices yet.': 'Belum ada invois.',
    'View purchases': 'Lihat pembelian', 'View invoices': 'Lihat invois', 'View quotations': 'Lihat sebut harga',
    'No quotations yet.': 'Belum ada sebut harga.'
});

const MSM = { January: 'Januari', February: 'Februari', March: 'Mac', April: 'April', May: 'Mei', June: 'Jun', July: 'Julai', August: 'Ogos', September: 'September', October: 'Oktober', November: 'November', December: 'Disember' };

const RX = [[/^For the (month|year) ended (\d+) (\w+) (\d{4})$/, (m, k, d, mo, y) => `Bagi ${k == 'month' ? 'bulan' : 'tahun'} berakhir ${d} ${MSM[mo] ?? mo} ${y}`], [/^For the period ended (\d+) (\w+) (\d{4}) \(year to date\)$/, (m, d, mo, y) => `Bagi tempoh berakhir ${d} ${MSM[mo] ?? mo} ${y} (sehingga kini)`], [/^As at (\d+) (\w+) (\d{4})$/, (m, d, mo, y) => `Pada ${d} ${MSM[mo] ?? mo} ${y}`], [/^(\w+) (\d{4})$/, (m, mo, y) => MSM[mo] ? `${MSM[mo] ?? mo} ${y}` : m], [/^(\d{4}) \(year to date\)$/, '$1 (sehingga kini)'], [/^(.+) theme applied$/, 'Tema $1 digunakan'], [/^(\w+) theme$/, 'Tema $1'], [/^(\d+) in stock$/, '$1 dalam stok'], [/^Use (.+)$/, 'Guna $1'], [/^Jan (\d+), (\d{4})$/, '$1 Jan $2'], [/^Nothing matches “(.*)”\. Try a name, email or transaction ID\.$/, 'Tiada padanan untuk “$1”. Cuba nama, e-mel atau ID transaksi.'], [/^Revenue trend for the last (\d+) days$/, 'Trend pendapatan $1 hari lepas']];

const t = s => { if (LANG != 'ms')
    return s; const k = s.trim(); if (Object.hasOwn(MS, k))
    return s.replace(k, () => MS[k]); for (const [r, v] of RX)
    if (r.test(k))
        return s.replace(k, k.replace(r, v)); return s; };

function tr(root) {
    const w = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    let n;
    while (n = w.nextNode()) {
        if (!n.data.trim() || n.parentElement?.closest('.assistant, [translate="no"]'))
            continue;
        n._o ??= n.data;
        const v = t(n._o);
        if (n.data !== v)
            n.data = v;
    }
    root.querySelectorAll('[placeholder],[aria-label],[title]').forEach(e => ['placeholder', 'aria-label', 'title'].forEach(a => { if (e.hasAttribute(a) && !e.closest('.assistant')) {
        const o = (e._oa ??= {});
        o[a] ??= e.getAttribute(a);
        e.setAttribute(a, t(o[a]));
    } }));
}

function setLang(l, init) {
    LANG = l;
    document.documentElement.lang = l == 'ms' ? 'ms' : 'en';
    document.querySelectorAll('[data-l]').forEach(b => { b.classList.toggle('on', b.dataset.l == l); b.setAttribute('aria-pressed', b.dataset.l == l); });
    if (!init) {
        render();
        tr($('#view'));
        tr($('#dlg'));
    }
}


Object.assign(MS, {
    'Data backup': 'Sandaran data', 'Download backup': 'Muat turun sandaran', 'Accounting': 'Perakaunan',
    'Download a copy of your records and settings.': 'Muat turun salinan rekod dan tetapan anda.',
    'Chart of accounts': 'Carta akaun', 'Manual journal entry': 'Catatan jurnal manual',
    'Create liability and equity accounts in the chart, then record their balances in the journal.': 'Cipta akaun liabiliti dan ekuiti dalam carta akaun, kemudian rekodkan bakinya dalam jurnal.',
    'Deduct stock when sold': 'Tolak stok apabila dijual', 'Stock not tracked': 'Stok tidak dipantau',
    'Allow price changes at checkout': 'Benarkan ubah harga semasa jualan',
    'Stall POS': 'POS Gerai', 'Manage cashiers': 'Urus juruwang', 'Cashier login': 'Log masuk juruwang',
    'Receipt print logo': 'Logo cetakan resit',
    'Used only when printing receipts. Upload a PNG or JPEG up to 256 KB.': 'Khusus untuk cetakan resit. Muat naik PNG atau JPEG sehingga 256 KB.',
    'Receipt settings': 'Tetapan resit',
    'Receipt paper size': 'Saiz kertas resit',
    'Offer queue numbers at checkout': 'Tawarkan nombor giliran semasa bayaran',
    'Add queue number': 'Tambah nombor giliran',
    'Queue number': 'Nombor giliran',
    'Using your regular logo for printing.': 'Cetakan menggunakan logo biasa anda.',
    'Upload receipt print logo': 'Muat naik logo cetakan resit',
    'Use regular logo': 'Guna logo biasa',
    'The receipt print logo could not be read.': 'Logo cetakan resit tidak dapat dibaca.',
    'Upload a valid PNG or JPEG receipt print logo up to 4096 pixels wide and tall.': 'Muat naik logo cetakan resit PNG atau JPEG yang sah, sehingga 4096 piksel lebar dan tinggi.',
    'Download PNG': 'Muat turun PNG', 'Print (A4)': 'Cetak (A4)',
    'Allow custom items in Quick Sale': 'Benarkan item tempahan dalam Jualan Segera',
    'Loading the workspace…': 'Sedang memuatkan ruang kerja…',
    'Custom items are disabled in Quick Sale.': 'Item tempahan dimatikan dalam Jualan Segera.',
    'Enter an item name and price for each custom item.': 'Isi nama dan harga setiap item tempahan.',
    'Could not download the receipt PNG. Please try again.': 'PNG resit tidak dapat dimuat turun. Sila cuba lagi.',
    'Print receipt': 'Cetak resit', 'Download PDF (A4)': 'Muat turun PDF (A4)',
    'Could not download the PDF. Try again or use Print / Save PDF.': 'PDF tidak dapat dimuat turun. Cuba lagi atau gunakan Cetak / Simpan PDF.',
    'Customer phone (optional)': 'Telefon pelanggan (pilihan)',
    'Payment QR code': 'Kod QR bayaran', 'Upload payment QR code': 'Muat naik kod QR bayaran',
    'Remove QR code': 'Buang kod QR', 'Scan to pay': 'Imbas untuk bayar',
    'Upload a PNG or JPEG up to 256 KB to show on invoices.': 'Muat naik PNG atau JPEG sehingga 256 KB untuk dipaparkan pada invois.',
    'Choose a PNG or JPEG image up to 256 KB.': 'Pilih imej PNG atau JPEG sehingga 256 KB.',
    'The payment QR image could not be read.': 'Imej kod QR bayaran tidak dapat dibaca.',
    'Upload a valid PNG or JPEG payment QR image up to 4096 pixels wide and tall.': 'Muat naik imej PNG atau JPEG kod QR bayaran yang sah, sehingga 4096 piksel lebar dan tinggi.',
    'Daily': 'Harian', 'Daily Report': 'Laporan Harian', 'Report date': 'Tarikh laporan',
    'Monthly statement': 'Penyata Bulanan',
    'Default language': 'Bahasa lalai', 'Report period': 'Tempoh laporan',
    'Made for busy workdays by': 'Untuk hari kerja yang sibuk, hasil usaha',
    'Log out': 'Log keluar', 'Save settings': 'Simpan tetapan', 'Issue invoice': 'Keluarkan invois', 'New invoice': 'Invois baharu',
    'View invoice': 'Lihat invois', 'Record payment': 'Rekod bayaran', 'Record full payment': 'Rekod bayaran penuh',
    'Payment date': 'Tarikh bayaran', Account: 'Akaun', Bank: 'Bank', Cash: 'Tunai',
    'Items (optional)': 'Item (pilihan)', Reference: 'Rujukan', Other: 'Lain-lain', Edit: 'Sunting', Unpaid: 'Belum dibayar',
    Converted: 'Ditukar kepada invois', 'Save product': 'Simpan produk', 'Edit product': 'Sunting produk',
    'Show new orders': 'Tunjukkan pesanan baharu', 'Show unpaid supplier balances': 'Tunjukkan baki pembekal belum dibayar',
    'Start date': 'Tarikh mula', Archive: 'Arkibkan', Archived: 'Diarkibkan', 'Trial balance': 'Imbangan duga',
    'No employees for this month.': 'Tiada pekerja bagi bulan ini.',
    'No revenue posted in this period.': 'Tiada hasil dicatat bagi tempoh ini.',
    'Loading the report…': 'Memuatkan laporan…', 'Management reports calculated from posted journal entries.': 'Laporan pengurusan dikira daripada catatan jurnal.',
    'Include EPF, SOCSO and EIS estimates': 'Sertakan anggaran KWSP, PERKESO dan SIP',
    'Payroll estimates use the assumptions from the draft. Review actual contribution amounts before processing payroll.': 'Anggaran gaji menggunakan andaian draf. Semak jumlah caruman sebenar sebelum memproses gaji.',
    'Settings saved.': 'Tetapan disimpan.', 'Payment recorded.': 'Bayaran direkodkan.',
    'Product saved.': 'Produk disimpan.', 'Quotation created.': 'Sebut harga dicipta.',
    'Keep past payroll records and stop future calculations for this employee.': 'Simpan rekod gaji lama dan hentikan pengiraan akan datang untuk pekerja ini.'
});

Object.assign(MS, {
    "Invoice date": "Tarikh invois", "Due date (optional)": "Tarikh akhir (pilihan)",
    "Add line": "Tambah baris", "Remove line": "Buang baris", "Invoice issued.": "Invois dikeluarkan."
});

Object.assign(MS, {
    'Loading the workspace…': 'Memuatkan ruang kerja…',
    'Retry': 'Cuba lagi',
    'Please sign in again.': 'Sila log masuk semula.',
    'The workspace database update is pending. Run the database migrations, then retry.':
        'Kemas kini pangkalan data belum selesai. Jalankan migrasi pangkalan data dan cuba lagi.'
});

Object.assign(MS, {
    'Reference number (optional)': 'Nombor rujukan (pilihan)', 'Convert to invoice': 'Tukar kepada invois',
    'Add category': 'Tambah kategori', 'Category name': 'Nama kategori', 'Save category': 'Simpan kategori',
    'Category saved.': 'Kategori disimpan.', 'Add supplier': 'Tambah pembekal', 'Save supplier': 'Simpan pembekal',
    'Supplier saved.': 'Pembekal disimpan.', 'Supplier name': 'Nama pembekal',
    'Phone (optional)': 'Telefon (pilihan)', 'Email (optional)': 'E-mel (pilihan)', 'Unpaid balance': 'Baki belum dibayar'
});

Object.assign(MS, {
  'Quick Sale':'Jualan Segera', 'Save sale':'Simpan jualan', 'Sale saved.':'Jualan disimpan.',
  'Add an in-stock product before recording a sale.':'Tambah produk yang ada stok sebelum merekod jualan.',
  'e.g. Includes installation':'cth. Termasuk pemasangan', 'Customer receipt':'Resit pelanggan',
  'Received from':'Diterima daripada', 'Payment date':'Tarikh bayaran', 'Payment reference':'Rujukan bayaran',
  'Amount received':'Jumlah diterima',
  'Amount received (MYR)':'Jumlah diterima (MYR)', 'Customer (optional)':'Pelanggan (pilihan)', 'Custom line':'Tempahan',
  'Payment method':'Kaedah bayaran', 'Payment reference (optional)':'Rujukan bayaran (pilihan)', 'QR Code':'Kod QR',
  'Receipts':'Resit', 'Receipt':'Resit', 'Find receipt':'Cari resit', 'No matching receipts.':'Tiada resit yang sepadan.',
  'Find transaction':'Cari transaksi', 'No matching transactions.':'Tiada transaksi yang sepadan.',
  'Transaction views':'Paparan transaksi', 'Sale, invoice, receipt or customer':'Jualan, invois, resit atau pelanggan',
  'Receipt, sale, invoice, customer or payment reference':'Resit, jualan, invois, pelanggan atau rujukan bayaran',
  'Discount value':'Nilai diskaun', 'No discount':'Tiada diskaun', 'Fixed amount (MYR)':'Jumlah tetap (MYR)', 'Percentage':'Peratusan',
  'Recurring commitment':'Komitmen berulang', 'Recurring commitments':'Komitmen berulang', 'Frequency':'Kekerapan',
  'Weekly':'Mingguan', 'Monthly':'Bulanan', 'Yearly':'Tahunan', 'Next due date':'Tarikh akhir seterusnya',
  'Stop commitment':'Hentikan komitmen', 'Record purchase':'Rekod pembelian'
});

Object.assign(MS, {
    'Income': 'Pendapatan',
    'Expenses': 'Perbelanjaan',
    'Record income': 'Rekod pendapatan',
    'Record expense': 'Rekod perbelanjaan',
    'Record Friday collection': 'Rekod Kutipan Jumaat',
    'Friday collection statement': 'Penyata Kutipan Jumaat',
    'Save expense': 'Simpan perbelanjaan',
    'Expense saved.': 'Perbelanjaan disimpan.',
    'Find expense': 'Cari perbelanjaan',
    'No matching expenses.': 'Tiada perbelanjaan yang sepadan.',
});

Object.assign(MS, {
    'Overview': 'Ringkasan',
    'Bank accounts': 'Akaun Bank',
    'AI connection': 'Sambungan AI',
    'AI assistant': 'Pembantu AI',
    'Bank account': 'Akaun bank',
    'Bank transfer': 'Pindahan bank',
    'Additional receipt details (optional)': 'Butiran tambahan resit (pilihan)',
    'Print landscape (A4)': 'Cetak melintang (A4)',
    'Print thermal receipt': 'Cetak resit gulung',
    'Landscape PDF (A4)': 'PDF melintang (A4)',
    'Receipt details': 'Butiran terimaan',
});

Object.assign(MS, { 'Statement signatures': 'Tandatangan Penyata' });

Object.assign(MS, {
    'Income statement': 'Penyata Pendapatan',
    'Expense statement': 'Penyata Perbelanjaan',
    'Statement month': 'Bulan penyata',
    'This month': 'Bulan ini', 'This year': 'Tahun ini',
    'Loading transactions…': 'Memuatkan transaksi…',
    'Account / Method': 'Akaun / Kaedah',
    'Money in': 'Wang masuk',
    'Money out': 'Wang keluar',
    'Transaction pages': 'Halaman transaksi',
    'No transactions for this month.': 'Tiada transaksi untuk bulan ini.',
    'Previous': 'Sebelumnya',
    'Next': 'Seterusnya',
});

Object.assign(MS, {
    'Add income category': 'Tambah kategori pendapatan',
    'Add expense category': 'Tambah kategori perbelanjaan',
    'Ledger account': 'Akaun lejar',
    'Choose ledger account': 'Pilih akaun lejar',
    'Choose category': 'Pilih kategori',
});

Object.assign(MS, {
    'New payment voucher': 'Baucar Bayaran Baharu',
    'Voucher number': 'No. baucar',
    'Payee or organisation': 'Nama penerima atau organisasi',
    'Cheque': 'Cek',
    'Cheque number': 'Nombor cek',
});

Object.assign(MS, {
    'Edit': 'Sunting',
    'Delete': 'Padam',
    'Actions': 'Tindakan',
    'Edit transaction': 'Sunting transaksi',
    'Delete transaction': 'Padam transaksi',
    'Save changes': 'Simpan perubahan',
    'Delete this transaction from the list and statements?': 'Padam transaksi ini daripada senarai dan penyata?',
    'Transaction updated.': 'Transaksi dikemas kini.',
    'Transaction deleted.': 'Transaksi dipadam.',
});

MS['Annual statements'] = 'Penyata Tahunan';

Object.assign(MS, {
    'Statement year': 'Tahun penyata',
    'Download PDF': 'Muat turun PDF',
    'Full annual statement': 'Penyata Tahunan Lengkap',
    'Cash flow summary': 'Ringkasan Aliran Tunai',
    'Annual income statement': 'Penyata Pendapatan Tahunan',
    'Annual expense statement': 'Penyata Perbelanjaan Tahunan',
    'Annual Friday collections': 'Penyata Kutipan Jumaat Tahunan',
});
