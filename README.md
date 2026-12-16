# Base Masjid v1.0.0

A PHP and JavaScript accounting app for one masjid or surau per installation. It includes invoices, quotations, Quick Sale, customer receipts, purchases, daily wages, accounting reports, and SQLite backup downloads.

Open **Laporan → Penyata Bulanan** to view or print a monthly bank or cash statement with opening, running, and closing balances.

The mobile workspace uses an icon-based launcher. The launcher opens Quick Sale, invoice, quotation, and purchase forms directly. Users can switch to the full dashboard.

- [Hostinger installation and upgrades](INSTALL-HOSTINGER.md)
- [Development and future modules](MAINTAINING.md)

This repository contains the application source. To prepare an uploadable copy, install the production dependencies from the included Composer lock file:

```sh
cd public_html/_base_admin_private
composer install --no-dev --optimize-autoloader
```

Use PHP 8.3 or newer with PDO SQLite. Keep each installation's `.env`, SQLite database, and downloaded backups outside source control.
