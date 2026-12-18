# Base Masjid Shared V1.0.0S

One PHP installation serves multiple mosques. Each mosque has its own SQLite ledger. A private registry handles sign-in, activation and personal Gemini keys. Use a fresh domain for the shared branch. The main branch remains independent. It includes income receipts, expenses, cash payment vouchers, purchases, reports, and SQLite backup downloads.

Open **Transaksi → Penyata Bulanan** for a single monthly cashflow statement covering cash and all registered bank accounts. **Penyata Pendapatan** and **Penyata Perbelanjaan** are available for separate monthly totals and PDF downloads. It shows the purpose, account, method, and combined running balance. Internal transfers move funds between accounts without increasing the monthly receipts or payments. Set the names and positions under **Tetapan → Tandatangan Penyata**. The A4 download is a separate, searchable PDF with mosque particulars, repeated table headings, page numbers, and spaces for the bendahari and pengerusi to sign. Record Friday collections under **Pendapatan → Kutipan Jumaat**, then open **Penyata Kutipan Jumaat** for weekly totals and the monthly total.

The mobile workspace uses an icon-based launcher. The mobile launcher has shortcuts for Pendapatan, Perbelanjaan, Transaksi, and the two statements.

- [Hostinger installation and upgrades](INSTALL-HOSTINGER.md)
- [Development and future modules](MAINTAINING.md)

## First registration

Follow the installation guide to set up the private registry and outgoing SMTP mail. Issue a single-use key with `php artisan masjid:issue person@example.org`. The recipient opens **Daftar akaun**, enters their email and key, then confirms the six-digit code from their inbox. They can sign in with a Malaysian or international phone number or their verified email, plus their password.

A new invitation provisions a new mosque unless the operator explicitly supplies `--join=existing-admin@example.org`. Invited administrators can view and change all the mosque's financial records. Each person's Gemini key remains separate. See [installation and operations](INSTALL-HOSTINGER.md) for the full procedure.
