# Base Masjid Shared V1.0.0S

## Fresh site only

Use a separate HTTPS website or subdomain and a fresh directory. **Do not extract this package over an independent site.** Existing independent accounts, ledgers and API keys are not imported. Keep that site running separately.

The ZIP includes the application source, assets and Composer lock file. It requires PHP 8.3 or newer, Composer 2, PDO SQLite, OpenSSL, mbstring, fileinfo, XML, a writable private directory above the web root and an SMTP mailbox that can send verification codes. The examples use Hostinger PHP 8.3. Match the PHP version for both SSH and the website.

1. Enable HTTPS and force HTTPS in hPanel. Extract the package in the new domain's directory, one level above its `public_html`. Keep hidden files, especially the included `.htaccess` files. Keep the ZIP and instructions outside the public directory. The Laravel app is in `public_html/_base_admin_private`.
2. Open SSH in the **new domain directory**. If unsure which directory you are in, use `find "$HOME/domains" -name artisan -type f` and locate the new shared domain. Go to the directory containing its `artisan` file. From the new domain directory, run the following.

```bash
cd public_html/_base_admin_private &&
test -f artisan && test -f composer.lock &&
test ! -f .env && test ! -e database/database.sqlite &&
test ! -e ../../basemasjid-data &&
cp .env.example .env && chmod 600 .env
```

3. Edit that private `.env` in hPanel. Set `APP_URL` to the full HTTPS origin of the new shared site, without a trailing slash. Keep production mode, debug off and the secure session settings. Fill in the mail values using your mailbox's outgoing server details. For an implicit TLS mailbox, the supplied defaults are `MAIL_SCHEME=smtps` and `MAIL_PORT=465`. For STARTTLS on port 587 use `MAIL_SCHEME=smtp` and `MAIL_PORT=587`. Enter the SMTP host, username, password, and authorized sender address. Quote passwords containing special characters in the environment file. Never put credentials in Git, the public folder or a support message.
4. Run this once in the same app directory. Generate the application key **only on first installation**. The database and saved Gemini keys rely on the same private application configuration on later releases.

```bash
test -f .env && grep -qx 'APP_KEY=' .env &&
test ! -e ../../basemasjid-data &&
/opt/alt/php83/usr/bin/php /usr/local/bin/composer2 install --no-dev --optimize-autoloader &&
/opt/alt/php83/usr/bin/php artisan key:generate --force &&
/opt/alt/php83/usr/bin/php artisan masjid:install
```

5. Expect a registry with zero mosque databases. Before admitting users, verify the login page works over HTTPS and the private folder is blocked. A request to `/_base_admin_private/.env` must return 403 or 404. Check that server or CDN caching is disabled for `/admin` and its subpaths. If the host terminates TLS upstream, it must pass the verified HTTPS state to PHP.

## Issue a key and register

Run these operator commands from the app directory. Replace the sample addresses with addresses you have verified. Each registration creates a **new** mosque by default.

```bash
/opt/alt/php83/usr/bin/php artisan masjid:issue bendahari@example.org
```

Send the displayed key privately to that person. A key is tied to their email, is shown once, expires after 14 days by default and works once. Issuing another key for the same email revokes the previous unused key. Use `--days=7` to change the validity. There is no default password or public key generator.

1. Open `/admin/register` or select **Daftar akaun** from the login page.
2. Enter the matching email and key. The same browser must complete verification. Enter the six-digit code sent by email within 10 minutes. Five incorrect attempts invalidate it. If necessary, restart registration with the same unused activation key.
3. Enter the mosque name, administrator's name, a unique telephone number and a password of at least 12 characters. The mosque database is created after verification. The phone number is a login identifier. No SMS is sent.
4. Use either the phone number or email and password on `/admin/login`. Malaysian formats such as `0123456789` and `+60123456789` identify the same account. For other countries, include the international dialing code with a plus sign. **Lupa kata laluan?** sends a code to the verified email.
5. Each person can use **Tetapan → Sambungan AI** to save, replace, test or delete their own Gemini key. The key is encrypted on the server. It is used to call Google when that user runs a test or submits an assistant request. Keep the server and the application key private.

## Give another person access to an existing mosque

Verify the mosque's authorization first. The new administrator will have full access to transactions, reports, edits, deletions, settings and ledger backups. The existing administrator's email identifies the destination. The invitee cannot choose a mosque by editing a URL or form field.

```bash
/opt/alt/php83/usr/bin/php artisan masjid:issue pengerusi@example.org --join=bendahari@example.org
```

Check the destination printed by the command before sharing the key. The invitee follows the same registration steps without entering a new mosque name. They configure their own Gemini key.

## Access and recovery

Run only the command for the intended operation.

| Operation | Artisan command |
|---|---|
| Revoke an unused key | `php artisan masjid:revoke person@example.org` |
| Disable one login | `php artisan masjid:access person@example.org disable` |
| Enable one login | `php artisan masjid:access person@example.org enable` |
| Suspend an entire mosque | `php artisan masjid:access person@example.org suspend` |
| Resume the mosque | `php artisan masjid:access person@example.org resume` |

Use `/opt/alt/php83/usr/bin/php` in place of `php` if the SSH default is older. Suspending a mosque affects every administrator, including the person named in the command.

- If email is missing, check spam, the SMTP credentials, outgoing port and sender. Clear configuration after editing the environment with `php artisan config:clear`. There is no operator bypass code.
- The server stores `basemasjid-data/registry.sqlite` and one randomly named SQLite ledger per mosque **beside** `public_html`. Never place that data directory inside the web root. Keep the application key and credentials separately protected. The registry stores identities and encrypted personal keys. The in-app backup downloads only the signed-in mosque's accounts.
- Before upgrades, put the shared app in maintenance mode with `php artisan down`, let active writes finish and take a consistent backup of the entire private data directory and the private environment configuration. Keep them protected and test restoration separately. Restore the matching registry, ledgers and application key together. Substituting another mosque's ledger will fail the identity check.
- To upgrade an existing **shared** installation, preserve the private data directory, `.env`, storage and application key. Deploy the updated shared code, install the locked dependencies, run `php artisan optimize:clear` and `php artisan masjid:install`. Confirm all ledgers pass before `php artisan up`. Running `migrate` alone updates only the registry.
- Before serving real records, test registration, mail delivery, login, reset, two-mosque separation, backups and restore on your host. The package has no live SMTP credentials, user records, database files or Gemini keys.
