# Maintaining Base Masjid v1.0.0

The app is Laravel and SQLite with Blade and plain JavaScript. `public_html/_base_admin_private` contains server code, migrations, and tests. `public_html/workspace` contains the dashboard assets. The build identifier in `config/app.php` is used to refresh cached assets.

## POS

Start with `app/Domain/QuickSales.php`. It looks up catalog prices on the server, enforces the installation’s custom item policy, and handles a retried sale submission by its request UUID. `Books::quickSale()` saves the sale, stock deductions for tracked products, journal and customer receipt in one database transaction. A POS can use that flow from a separate authenticated controller and view. Keep the same request UUID when retrying a submission. For features such as split tenders or returns, extend the data model first so the sale and its settlements can be traced to the ledger.

## Accounting

V1 already records balanced debit and credit entries and offers manual posting and a trial balance. `app/Domain/Journal.php` is the shared posting service. `Books` handles the accounting rules for invoices, purchases, sales, and payments. Money is stored in integer sen. Keep writes to a document and its postings in the same transaction. Build future accountant-facing features, such as reconciliation, closing periods, or reversing an entry, on the same journals.

## Optional modules

Give each new module its own route group, controller and views. Keep its enablement specific to the installation. Enforce module access on the server as well as reflecting it in navigation. Add tables or columns through new migrations, keeping the published migrations intact. Verify both a fresh install and an upgrade with existing transactions before shipping.
