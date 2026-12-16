# Base Masjid v1.0.0

A PHP and JavaScript accounting app for one masjid or surau per installation. It includes income receipts, expenses, cash payment vouchers, purchases, reports, and SQLite backup downloads.

Open **Transaksi → Penyata Bulanan** for a single monthly cashflow statement covering cash and all registered bank accounts. **Penyata Pendapatan** and **Penyata Perbelanjaan** are available for separate monthly totals and PDF downloads. It shows the purpose, account, method, and combined running balance. Internal transfers move funds between accounts without increasing the monthly receipts or payments. Set the names and positions under **Tetapan → Tandatangan Penyata**. The A4 download is a separate, searchable PDF with mosque particulars, repeated table headings, page numbers, and spaces for the bendahari and pengerusi to sign. Record Friday collections under **Pendapatan → Kutipan Jumaat**, then open **Penyata Kutipan Jumaat** for weekly totals and the monthly total.

The mobile workspace uses an icon-based launcher. The mobile launcher has shortcuts for Pendapatan, Perbelanjaan, Transaksi, and the two statements.

- [Hostinger installation and upgrades](INSTALL-HOSTINGER.md)
- [Development and future modules](MAINTAINING.md)

This repository contains the application source. To prepare an uploadable copy, install the production dependencies from the included Composer lock file:

```sh
cd public_html/_base_admin_private
composer install --no-dev --optimize-autoloader
```

Use PHP 8.3 or newer with PDO SQLite. Keep each installation's `.env`, SQLite database, and downloaded backups outside source control.

Manage bank account names under **Tetapan → Akaun Bank**, then select the receiving or paying account for bank and QR entries. Receipts offer an A4 landscape PDF and print layout, plus a separate thermal print and PNG.
