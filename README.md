# Base Masjid v1.0.0

A PHP and JavaScript accounting app for one masjid or surau per installation. It includes income receipts, expenses, cash payment vouchers, purchases, reports, and SQLite backup downloads.

Open **Transaksi → Penyata Bulanan** to view, download or print a monthly bank or cash statement. Record Friday collections under **Pendapatan → Kutipan Jumaat**, then open **Penyata Kutipan Jumaat** for weekly totals and the monthly total.

The mobile workspace uses an icon-based launcher. The mobile launcher has shortcuts for Pendapatan, Perbelanjaan, Transaksi, and the two statements.

- [Hostinger installation and upgrades](INSTALL-HOSTINGER.md)
- [Development and future modules](MAINTAINING.md)

This repository contains the application source. To prepare an uploadable copy, install the production dependencies from the included Composer lock file:

```sh
cd public_html/_base_admin_private
composer install --no-dev --optimize-autoloader
```

Use PHP 8.3 or newer with PDO SQLite. Keep each installation's `.env`, SQLite database, and downloaded backups outside source control.
