# Maintaining Base Masjid Shared V1.0.0S

The app is Laravel and SQLite with Blade and plain JavaScript. `public_html/_base_admin_private` contains server code, migrations, and tests. `public_html/workspace` contains the dashboard assets. The build identifier in `config/app.php` is used to refresh cached assets.

## Shared data boundaries

- The default connection is `registry`. Central migrations live in `database/migrations`. User records are pinned to that connection.
- Put all bookkeeping routes inside the authenticated group with `UseMosqueDatabase`. Never derive a database path from a request. The middleware verifies the authenticated membership and the ledger identity and restores the previous connection after the request. CSV callbacks reopen that same ledger when streamed.
- Keep ledger migrations in `database/masjid`. Use `php artisan masjid:install` for registry and ledger upgrades. The initial ledger migrations match the independent branch. The extra shared migration removes the empty local login table.
- An activation key sets the destination. A new key without a join target provisions a new ledger. Personal Gemini secrets must stay outside the ledger and all browser responses.
- Use ordinary PHP request workers. Concurrent tasks sharing the same mutable database manager and long-running application servers have not been validated. Any future background task must explicitly authorize and scope its mosque before querying.
- From a disposable source checkout, install locked development dependencies, clear the config cache, then run `php vendor/bin/phpunit`. The tests require an in-memory registry and create separate temporary SQLite files. Include cross-mosque reads, writes, streams and downloads in regression tests.

## Receipts and cash vouchers

The receipt and voucher forms submit a request UUID. `Books::treasuryDocument()` records the document and posts it to the journal in one database transaction. Repeat submissions reuse the same record. The voucher register also includes purchases settled in cash, using their original payment posting.

## Accounting

V1 already records balanced debit and credit entries and offers manual posting and a trial balance. `app/Domain/Journal.php` is the shared posting service. `Books` handles the accounting rules for invoices, purchases, sales, and payments. Money is stored in integer sen. Keep writes to a document and its postings in the same transaction. Build future accountant-facing features, such as reconciliation, closing periods, or reversing an entry, on the same journals.

## Optional modules

Give each new module its own route group, controller and views. Keep its enablement specific to the installation. Enforce module access on the server as well as reflecting it in navigation. Add tables or columns through new migrations, keeping the published migrations intact. Verify both a fresh install and an upgrade with existing transactions before shipping.
