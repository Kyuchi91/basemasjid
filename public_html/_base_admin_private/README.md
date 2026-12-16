# Base Admin Accounting

A Laravel 13 and JavaScript application for one business per installation. This version uses MYR, SQLite, and the original Base Admin pixel art. The frontend uses Blade templates and plain JavaScript, so it has no frontend build step.

## Run locally

Use PHP 8.3 or newer with the Laravel extensions and PDO SQLite enabled, and install Composer 2. Open a terminal inside the extracted `base-admin-laravel` folder and run:

```sh
composer install
composer setup
php artisan accounting:admin
php artisan serve
```

Open <http://127.0.0.1:8000/admin/login> and log in with the administrator account you just created. `composer setup` copies `.env.example` when needed, generates the application key once, and runs pending migrations. The database starts with a chart of accounts and empty books.

## Try the first workflow

1. **Invoices**. Issue an invoice to a test customer with a single RM150.25 line. Open the invoice to print it or save it as a PDF from your browser.
2. **Suppliers**. Enter a supplier name, reference, and RM25.10 owed. The recorded date is set automatically.
3. **Overview**. The two unpaid totals should read RM150.25 and RM25.10. Record each full payment against Bank from the invoice and supplier screens.
4. **Reports**. With an otherwise empty database, the two payments leave RM125.15 in Bank. The profit and loss report shows RM125.15 net profit. Check the trial balance or export the postings from **Journal**.
5. **Settings**. Change the company name, colour theme, or invoice footer from the app.

Issuing an invoice posts to sales and accounts receivable. Recording a supplier balance posts to purchases and supplier costs and accounts payable. Settlements clear the related outstanding balance and update Cash or Bank. The supplier tracker is intended for costs in this release. Payments settle a single invoice or supplier balance in full. The journal also supports cash and bank income and expenses, plus balanced manual entries.

## Deploy an installation

- Use HTTPS and point your web server's document root at `public/`. Give the PHP process write access to `storage/`, `bootstrap/cache/`, and the SQLite database directory.
- Use a separate app directory and private database for each business. Copy `.env.example` to `.env`, set `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, and set `APP_URL` to the installation's HTTPS URL. Set `DB_DATABASE` to an absolute path on persistent storage outside `public/`. Create its parent directory before setup.
- Run `composer install --no-dev --optimize-autoloader`, `php artisan accounting:initialize`, `php artisan accounting:admin`, and `php artisan optimize`. Initialization creates the database if needed and runs pending migrations. Create the admin during initial setup.
- For updates, deploy the same release files to each installation and keep its `.env`, app key, and database. Back up the database, install the locked dependencies, clear the old caches with `php artisan optimize:clear`, run `php artisan migrate --force`, then run `php artisan optimize`. Check `/up` and log in after deploying.
- Keep `.env` and SQLite database files outside source control. Back up the database and installation configuration together.

## Tests

Run `composer test` after `composer install`. Tests use a temporary in-memory SQLite database.
