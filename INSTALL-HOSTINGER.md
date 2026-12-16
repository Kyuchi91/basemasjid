# Base Masjid v1.0.0

This is the v1.0.0 release for a dedicated Hostinger PHP site or subdomain. Each masjid or surau gets its own installation and SQLite database. For a source checkout, install the production dependencies with `composer install --no-dev --optimize-autoloader` inside `public_html/_base_admin_private` before uploading. Use PHP 8.3 or newer with PDO SQLite for both the website and SSH. No frontend build is required.

The mobile workspace uses an icon-based launcher. The launcher opens Quick Sale, invoice, quotation, and purchase forms directly. Users can switch to the full dashboard.

## Upgrade an existing installation

1. Back up the current `public_html` and the active database. Keep the private `.env` and application key with your backup.
2. Merge the **contents** of the ZIP's `public_html` into the site's existing `public_html`. Keep your existing `.env` and database. Skip the included root `index.html` if you customized the landing page. Upload all three `.htaccess` files, including the hidden files inside the application and its nested `public/` directory.
3. Open a terminal in the site's `public_html/_base_admin_private` directory. For example:

   ```sh
   cd /path/to/site/public_html/_base_admin_private
   ```

4. Clear Laravel's cached files and apply any pending migrations:

   ```sh
   /opt/alt/php83/usr/bin/php artisan optimize:clear &&
   /opt/alt/php83/usr/bin/php artisan migrate --force &&
   /opt/alt/php83/usr/bin/php artisan migrate:status
   ```

5. Check that the migrations show **Ran**, including `2026_01_08_000000_add_stall_pos_access`, `2026_01_09_000000_add_pos_variable_price_to_products`, and `2026_01_10_000000_add_receipt_queue_numbers`. Open `/admin` with your existing login. **Transactions** contains the sales and receipt views. **Log out** is below your name in the sidebar.

## Install on a new site

1. In hPanel, create a PHP website or subdomain with HTTPS and enable PDO SQLite. Upload the contents of the ZIP's `public_html` into the site's `public_html`, starting with the root `.htaccess`. Keep the ZIP and this guide off the server.
2. From the site's `public_html/_base_admin_private` directory, run `test -f .env || cp .env.example .env`. Set `APP_URL` in `.env` to the site's HTTPS URL. The PHP process needs write access to `storage/`, `bootstrap/cache/`, and the SQLite database directory.
3. Run the following command to initialize the app and print the one-time first-admin setup link.

   ```sh
   /opt/alt/php83/usr/bin/php artisan accounting:initialize --setup-link
   ```

4. Open the setup link, create your first admin, then sign in at `/admin/login`. Repeat the setup independently for each business.

Use the PHP binary for the website's selected version if it differs from the Hostinger PHP 8.3 path in the examples.

## Download a data backup

Sign in and open **Settings → Data backup → Download backup**. Save the dated SQLite file somewhere private. It contains business records and saved settings, including the chart of accounts and posted journal entries. Keep a separate copy of your private `.env` and release files for disaster recovery.

To create liability and equity accounts, open **Settings → Accounting → Chart of accounts**. Use **Manual journal entry** for the corresponding balanced postings.

## Print and download documents

On a receipt, choose **Download PNG** to share it or **Print receipt** for a roll printer. Choose 80 mm or 58 mm under **Settings → Receipt settings**. Upload a receipt print logo there if your thermal printer needs a different logo from the one used in PNG downloads. The print dialog is given the receipt number as its suggested PDF filename. For invoices and quotations, use **Print (A4)** or **Download PDF (A4)**. Both use the document number and issue date in the suggested PDF filename. Select the matching paper size if your printer overrides the default.

## Quick Sale and product stock

To allow custom items, enable **Allow custom items in Quick Sale** in Settings and save. In **Products → Edit**, untick **Deduct stock when sold** to sell a catalog item without reducing its stock or requiring a positive stock count. This applies to Quick Sale, direct invoices, and quotations converted into invoices.

## Stall POS and pickup numbers

Open **Stall POS** from the sidebar. Manage cashier accounts in Settings. When queue numbers are enabled in **Receipt settings**, select **Add queue number** at checkout for customers who need to wait. The same daily sequence is used in Stall POS and Quick Sale.

## Mobile workspace

Open `/admin/mobile` or choose **Mobile view** from the regular dashboard. Tap an icon to open its section or entry form. **Full view** switches back, and the browser remembers your choice.

## Set up payment QR

Open **Settings → Payment QR code**, upload the PNG or JPEG from your payment provider, and click **Save settings**. The saved image appears on both paid and unpaid invoices, including when printed. Remove or replace it in the same setting. Open a test invoice and check that the printed code scans to the intended payment destination.

## Add Base Masjid to an Android home screen

Open `/admin` in Chrome and use **Add to Home screen** or **Install** from the browser menu. Remove and recreate older shortcuts to pick up the Base Masjid castle icon. The launcher uses the built-in Base Masjid logo.

If you use a custom landing page and also want installation from there, add these links inside its `<head>`:

```html
<link rel="manifest" href="/app.webmanifest">
<link rel="icon" type="image/png" sizes="192x192" href="/art/launcher-192.png">
```

The launcher icon and loading indicator update requires no database migration.

## Verify the deployment

With the site's HTTPS URL, check that `/` and `/admin/login` open, that `/admin` redirects to sign-in when signed out, and that private paths return **403** or **404**. Use a test installation for trial entries. Test the paths below after an upload or a server configuration change.

```sh
site=https://accounting.example
for path in / /admin/login /admin /_base_admin_private/.env \
  /_base_admin_private/database/database.sqlite /_base_admin_private/vendor/autoload.php
do
  curl -sS -o /dev/null -w "%{http_code} $path\n" "$site$path"
done
```
