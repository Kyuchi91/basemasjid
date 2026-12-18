<?php

namespace Tests;

use App\Domain\Books;
use App\Domain\Journal;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

final class AccountingTest extends SharedTestCase
{
    private function admin(): User
    {
        return $this->accountingAdmin([
            'name' => 'Demo Admin', 'email' => 'admin@example.com', 'password' => Hash::make('Local test password 31'),
        ]);
    }

    public function test_login_protects_screens_and_posting(): void
    {
        $this->get('/admin/suppliers')->assertRedirect('/admin/login');
        $this->post('/admin/suppliers')->assertRedirect('/admin/login');
        $this->get('/login')->assertRedirect('/admin/login');
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk();
        $this->admin();
        $this->post('/admin/login', ['email' => 'admin@example.com', 'password' => 'invalid'])->assertSessionHasErrors('email');
        $this->post('/admin/login', ['email' => 'admin@example.com', 'password' => 'Local test password 31'])->assertRedirect();
        $this->assertAuthenticated();
        $this->get('/admin/login')->assertRedirect('/admin');
        $this->get('/admin')->assertOk();
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_invoice_and_supplier_settlements_post_once_and_feed_reports(): void
    {
        $this->actingAs($this->admin());
        $day = today()->toDateString();
        $invoice = [
            'request_id' => (string) Str::uuid(), 'customer' => 'Green Leaf', 'issued_on' => $day,
            'items' => [
                ['description' => 'Design', 'quantity' => '2', 'price' => '125.50'],
                ['description' => 'Print', 'quantity' => '1', 'price' => '49.00'],
            ],
        ];
        $supplier = [
            'request_id' => (string) Str::uuid(), 'supplier' => 'ABC Supply',
            'reference' => 'BILL-42', 'amount' => '75.25',
        ];

        $this->post('/admin/invoices', $invoice)->assertRedirect('/admin/invoices/1');
        $this->post('/admin/invoices', $invoice)->assertRedirect('/admin/invoices/1');
        $this->post('/admin/suppliers', $supplier)->assertRedirect('/admin/suppliers');
        $this->post('/admin/suppliers', $supplier)->assertRedirect('/admin/suppliers');
        $this->assertDatabaseCount('documents', 2);
        $this->assertDatabaseCount('journals', 2);
        $this->get('/admin/invoices/1')->assertOk()->assertSee('300.00')->assertSee('Unpaid');
        $this->get('/admin/suppliers')->assertOk()->assertSee('ABC Supply')->assertSee('BILL-42')->assertSee('75.25');
        $this->get('/admin/ledger-overview')->assertOk()->assertSee('RM 300.00')->assertSee('RM 75.25');
        $open = app(Books::class)->reports(null, $day)->keyBy('code');
        $this->assertSame(30000, (int) $open[1200]->balance);
        $this->assertSame(-7525, (int) $open[2000]->balance);

        $payment = ['paid_on' => $day, 'account' => '1100'];
        $this->post('/admin/payments/1', $payment)->assertRedirect('/admin/invoices/1');
        $this->post('/admin/payments/2', $payment)->assertRedirect('/admin/suppliers');
        $this->post('/admin/payments/2', $payment)->assertSessionHas('status', 'This balance was already paid.');
        $this->assertDatabaseCount('journals', 4);
        $this->assertDatabaseCount('journal_lines', 8);
        $this->get('/admin/invoices/1')->assertOk()->assertSee('Paid on');
        $this->get('/admin/suppliers')->assertOk()->assertSee('Settled on');
        $this->get('/admin/reports?to='.$day)->assertOk()->assertSee('224.75')->assertSee('Imbangan Duga');
        $closing = app(Books::class)->reports(null, $day)->keyBy('code');
        $this->assertSame(22475, (int) $closing[1100]->balance);
        $this->assertSame(0, (int) $closing->sum('balance'));
        $export = $this->get('/admin/journal.csv')->assertOk()->assertDownload('journal.csv');
        $this->assertStringContainsString('75.25', $export->streamedContent());
        $this->assertSame(0, DB::table('documents')->whereNull('paid_on')->count());
    }

    public function test_manual_entries_validate_and_cash_movements_use_the_selected_account(): void
    {
        $this->actingAs($this->admin());
        $day = today()->toDateString();
        $journal = [
            'request_id' => (string) Str::uuid(), 'posted_on' => $day, 'memo' => 'Owner contribution',
            'lines' => [
                ['code' => '1000', 'debit' => '200.30'],
                ['code' => '3000', 'credit' => '200.29'],
            ],
        ];
        $this->post('/admin/journal', $journal)->assertSessionHasErrors('lines');
        $this->assertDatabaseCount('journals', 0);
        $journal['lines'][1]['credit'] = '200.30';
        $this->post('/admin/journal', $journal)->assertRedirect('/admin/journal');
        $this->post('/admin/journal', $journal)->assertRedirect('/admin/journal');
        $this->post('/admin/journal/movement', [
            'request_id' => (string) Str::uuid(), 'posted_on' => $day, 'memo' => 'Stationery',
            'direction' => 'out', 'account' => '1000', 'category' => '5100', 'amount' => '15.07',
        ])->assertRedirect('/admin/journal');
        $this->assertDatabaseCount('journals', 2);
        $this->get('/admin/journal')->assertOk()->assertSee('Stationery');
        $this->get('/admin/reports')->assertOk()->assertSee('185.23');
        $this->post('/admin/accounts', ['code' => '5210', 'name' => 'Utilities', 'type' => 'expense'])->assertRedirect('/admin/accounts');
        $this->get('/admin/accounts')->assertOk()->assertSee('Utilities');
        $this->post('/admin/settings', ['company' => 'River Store', 'theme' => 'forest', 'footer' => 'Payment instructions'])->assertRedirect('/admin/settings');
        $this->get('/admin/ledger-overview')->assertOk()->assertSee('River Store')->assertSee('data-theme="forest"', false);
    }

    public function test_statements_highlight_the_return_section_and_keep_the_report_month(): void
    {
        $this->actingAs($this->admin());
        $this->get('/admin/reports?from=2024-03-01&to=2024-03-31')->assertOk()
            ->assertSee('id="trial-balance"', false)
            ->assertSee('/reports/monthly-statement?month=2024-03')
            ->assertSee('/reports/friday-collections?month=2024-03');

        $destinations = [
            'monthly-statement?month=2024-03' => 'transactions',
            'income-statement?month=2024-03' => 'transactions',
            'expense-statement?month=2024-03' => 'transactions',
            'friday-collections?month=2024-03' => 'transactions',
            'annual-statement?year=2024&from=transactions&month=2024-03' => 'transactions',
            'annual-statement?year=2024' => 'reports',
        ];
        foreach ($destinations as $path => $section) {
            $html = $this->get('/admin/reports/'.$path)->assertOk()->getContent();
            $this->assertMatchesRegularExpression('/<a [^>]*data-nav="'.$section.'"[^>]*aria-current="page"/', $html);
        }
    }

    public function test_date_filter_excludes_future_activity_and_keeps_opening_balances(): void
    {
        $this->actingAs($this->admin());
        foreach (['2025-01-15' => '100.00', '2025-02-15' => '35.10', '2025-03-15' => '10.00'] as $day => $amount) {
            $this->post('/admin/journal/movement', [
                'request_id' => (string) Str::uuid(), 'posted_on' => $day, 'memo' => 'Cash sale',
                'direction' => 'in', 'account' => '1000', 'category' => '4000', 'amount' => $amount,
            ])->assertRedirect('/admin/journal');
        }
        $rows = app(Books::class)->reports('2025-02-01', '2025-02-28')->keyBy('code');
        $this->assertSame(3510, (int) $rows[1000]->activity);
        $this->assertSame(13510, (int) $rows[1000]->balance);
        $this->get('/admin/reports?from=2025-02-01&to=2025-02-28')->assertOk()->assertSee('35.10')->assertSee('135.10');
    }

    public function test_monthly_statement_combines_bank_and_cash_and_carries_balances(): void
    {
        $url = '/admin/reports/monthly-statement?month=2024-02';
        $this->get($url)->assertRedirect('/admin/login');
        $this->actingAs($this->admin());

        $journal = app(Journal::class);
        $post = function (string $day, string $memo, string $debit, string $credit, int $amount) use ($journal) {
            $journal->post($day, $memo, [
                ['account_code' => $debit, 'debit' => $amount, 'credit' => 0],
                ['account_code' => $credit, 'debit' => 0, 'credit' => $amount],
            ], 'manual');
        };
        $post('2024-01-31', 'Prior month deposit', Books::BANK, Books::SALES, 10000);
        $post('2024-02-29', 'Utility payment', Books::PURCHASES, Books::BANK, 1275);
        $post('2024-02-01', 'Friday collection', Books::BANK, Books::SALES, 3500);
        $post('2024-02-29', 'Cash donation', Books::CASH, Books::SALES, 2000);
        $post('2024-03-01', 'Next month deposit', Books::BANK, Books::SALES, 500);

        $this->get($url)->assertOk()
            ->assertViewHas('opening', 10000)
            ->assertViewHas('entries', fn ($entries) => $entries->pluck('balance')->all() === [13500, 12225, 14225])
            ->assertViewHas('closing', 14225)
            ->assertSeeInOrder(['Baki Awal', 'Friday collection', 'Utility payment', 'Cash donation', 'Baki Akhir'])
            ->assertDontSee('name="account"', false)
            ->assertDontSee('Prior month deposit')->assertDontSee('Next month deposit');
        $this->get('/admin/reports/monthly-statement?month=2024-04')->assertOk()
            ->assertViewHas('opening', 14725)->assertViewHas('closing', 14725)
            ->assertSee('Tiada transaksi untuk bulan ini.');
    }

    public function test_treasury_documents_post_once_and_paid_cash_purchases_have_a_voucher(): void
    {
        $path = '/admin/workspace/';
        $this->postJson($path.'voucher', [])->assertUnauthorized();
        $this->actingAs($this->admin());
        $day = today()->toDateString();
        $receiptForm = [
            'request_id' => (string) Str::uuid(), 'party' => 'Penderma', 'purpose' => 'Tabung Jumaat',
            'day' => $day, 'amount' => '250.10', 'method' => 'qr', 'category' => '4100',
        ];
        $receipt = $this->postJson($path.'receipt', $receiptForm)->assertOk()->json();
        $this->postJson($path.'receipt', $receiptForm)->assertOk()->assertExactJson($receipt);
        $this->get($receipt['url'])->assertOk()->assertSee('Tabung Jumaat')->assertSee('250.10')->assertDontSee('Nombor giliran');

        $voucherForm = [
            'request_id' => (string) Str::uuid(), 'party' => 'Kontraktor', 'purpose' => 'Baiki lampu',
            'day' => $day, 'amount' => '80.05', 'category' => '5900',
        ];
        $this->postJson($path.'voucher', [...$voucherForm, 'category' => '4100'])->assertUnprocessable();
        $voucher = $this->postJson($path.'voucher', $voucherForm)->assertOk()->json();
        $this->postJson($path.'voucher', $voucherForm)->assertOk()->assertExactJson($voucher);
        $this->get($voucher['url'])->assertOk()->assertSee('Baucar Bayaran')->assertSee('Tandatangan penerima')->assertSee('80.05');
        $this->assertDatabaseCount('journals', 2);
        $this->assertDatabaseCount('customer_receipts', 1);

        $purchase = $this->postJson($path.'purchase', [
            'request_id' => (string) Str::uuid(), 'supplier' => 'Pembekal', 'amount' => '25.25', 'items' => ['Kertas'],
        ])->assertOk()->json('id');
        $this->get('/admin/vouchers/'.$purchase)->assertNotFound();
        $this->postJson($path.'payment', ['id' => $purchase, 'paid_on' => $day, 'method' => 'cash'])->assertOk();
        $this->get('/admin/vouchers/'.$purchase)->assertOk()->assertSee('Kertas');
        $this->getJson($path.'data')->assertOk()->assertJsonCount(2, 'vouchers')->assertJsonPath('purchases.0.voucher_url', route('vouchers.show', $purchase));
        $this->assertDatabaseCount('journals', 4);
        $balances = app(Books::class)->reports(null, $day)->keyBy('code');
        $this->assertSame(25010, (int) $balances[Books::BANK]->balance);
        $this->assertSame(-10530, (int) $balances[Books::CASH]->balance);
    }

    public function test_friday_collections_use_the_income_account_and_group_by_calendar_weeks(): void
    {
        $this->actingAs($this->admin());
        $account = app(Books::class)->fridayCollectionAccount();
        $this->assertNotNull($account);
        $this->assertDatabaseHas('accounts', ['code' => $account, 'name' => 'Kutipan Jumaat', 'type' => 'income']);
        $record = function (string $day, string $amount, string $category, string $method = 'cash') {
            $this->postJson('/admin/workspace/receipt', [
                'request_id' => (string) Str::uuid(), 'party' => 'Tabung', 'purpose' => 'Kutipan masjid',
                'day' => $day, 'amount' => $amount, 'category' => $category, 'method' => $method,
            ])->assertOk();
        };
        $record('2024-07-31', '12.00', $account);
        $record('2024-08-02', '30.00', $account);
        $record('2024-08-04', '10.50', $account, 'bank');
        $record('2024-08-05', '25.00', $account);
        $record('2024-08-09', '50.00', '4100');
        $record('2024-08-30', '75.50', $account);
        $record('2024-09-01', '90.00', $account);

        $response = $this->get('/admin/reports/friday-collections?month=2024-08')->assertOk()
            ->assertViewHas('weeks', fn ($weeks) => array_column($weeks, 'amount') === [4050, 2500, 0, 0, 7550])
            ->assertViewHas('total', 14100)
            ->assertSee('data-statement-download="Penyata-Kutipan-Jumaat-2024-08"', false);
        $this->assertSame(1, preg_match('/<script type="application\/json" id="monthly-statement-pdf-data">(.*?)<\/script>/s',
            $response->getContent(), $match));
        $data = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('friday', $data['scope']);
        $this->assertSame('141.00', $data['totalReceived']);
        $this->assertSame(['Minggu 5', '26/08/2024 – 31/08/2024', '75.50'], $data['entries'][4]);
        $this->assertSame(['40.50', '25.00', '0.00', '0.00', '75.50'], array_column($data['entries'], 2));
    }

    public function test_cash_and_bank_expenses_appear_in_transactions_and_the_monthly_pdf_view(): void
    {
        $this->actingAs($this->admin());
        $form = ['party' => 'Pembekal', 'day' => '2024-08-31', 'amount' => '40.00', 'category' => '5900'];
        $bank = [...$form, 'request_id' => (string) Str::uuid(), 'purpose' => 'Bayaran air', 'method' => 'bank'];
        $bankVoucher = $this->postJson('/admin/workspace/expense', $bank)->assertOk()->json();
        $this->postJson('/admin/workspace/expense', $bank)->assertOk()->assertExactJson($bankVoucher);
        $this->get($bankVoucher['url'])->assertOk()->assertSee('Bayaran air')->assertSee('Pindahan bank');
        $cash = [...$form, 'request_id' => (string) Str::uuid(), 'purpose' => 'Bayaran alat tulis', 'method' => 'cash'];
        $voucher = $this->postJson('/admin/workspace/expense', $cash)->assertOk()->json();
        $this->get($voucher['url'])->assertOk()->assertSee('Bayaran alat tulis');
        $this->assertDatabaseCount('journals', 2);

        $this->get('/admin/transactions?month=2024-08')->assertRedirect('/admin#transactions?month=2024-08');
        $this->getJson('/admin/transactions?month=2024-08')->assertOk()
            ->assertJsonPath('month', '2024-08')
            ->assertJsonPath('rows.0.memo', $voucher['number'].' · Bayaran alat tulis')
            ->assertJsonPath('rows.1.memo', $bankVoucher['number'].' · Bayaran air');
        $this->get('/admin/reports/monthly-statement?month=2024-08')->assertOk()
            ->assertViewHas('closing', -8000)
            ->assertSee('data-statement-download="Penyata-Bulanan-2024-08"', false);
    }

    public function test_cheque_expense_creates_one_printable_voucher_and_credits_the_selected_bank(): void
    {
        $this->actingAs($this->admin());
        $this->post('/admin/bank-accounts', ['name' => 'Bank Islam Program'])->assertRedirect('/admin/bank-accounts');
        $bank = Books::bankAccounts()->where('name', 'Bank Islam Program')->value('code');
        $category = DB::table('treasury_categories')->where('name', 'Saguhati Guru')->first();
        $form = [
            'request_id' => (string) Str::uuid(), 'party' => 'Ustaz Ahmad', 'purpose' => 'Ceramah Ramadan',
            'day' => '2024-03-22', 'amount' => '250.00', 'category_id' => $category->id, 'method' => 'cheque',
        ];
        $path = '/admin/workspace/expense';
        $this->postJson($path, [...$form, 'account' => $bank])->assertUnprocessable()
            ->assertJsonValidationErrors('payment_reference');
        $this->postJson($path, [...$form, 'payment_reference' => '000482'])->assertUnprocessable()
            ->assertJsonValidationErrors('account');
        $this->postJson($path, [...$form, 'payment_reference' => '000482', 'account' => Books::CASH])->assertUnprocessable()
            ->assertJsonValidationErrors('account');
        $this->assertDatabaseCount('journals', 0);

        $form += ['account' => $bank, 'payment_reference' => '000482'];
        $voucher = $this->postJson($path, $form)->assertOk()->json();
        $this->postJson($path, $form)->assertOk()->assertExactJson($voucher);
        $this->assertDatabaseCount('journals', 1);
        $this->assertDatabaseHas('journal_lines', ['account_code' => $bank, 'debit' => 0, 'credit' => 25000]);
        $this->assertDatabaseHas('journal_lines', ['account_code' => $category->account_code, 'debit' => 25000, 'credit' => 0]);
        $this->get($voucher['url'])->assertOk()->assertSee('Baucar Bayaran')->assertSee('No. cek')
            ->assertSee('000482')->assertSee('Bank Islam Program')->assertSee('Saguhati Guru')->assertSee('Ustaz Ahmad')
            ->assertSee('data-document-download="'.$voucher['number'].'"', false);
        $this->getJson('/admin/workspace/data')->assertOk()
            ->assertJsonPath('expenses.0.number', $voucher['number'])->assertJsonPath('expenses.0.reference', '000482')
            ->assertJsonPath('expenses.0.url', $voucher['url']);
        $this->getJson('/admin/transactions?month=2024-03')->assertOk()
            ->assertJsonPath('rows.0.method', 'Cek')->assertJsonPath('rows.0.cheque_number', '000482')->assertJsonPath('rows.0.paid', 25000);
        $this->getJson('/admin/reports/expense-statement?month=2024-03')->assertOk()
            ->assertJsonPath('totalPaid', '250.00')->assertSee('No. cek 000482');
    }

    public function test_existing_bank_paid_expenses_and_supplier_payments_have_vouchers(): void
    {
        $this->actingAs($this->admin());
        $legacy = DB::table('documents')->insertGetId([
            'request_id' => (string) Str::uuid(), 'party' => 'Persatuan', 'kind' => 'expense',
            'issued_on' => '2024-04-01', 'paid_on' => '2024-04-01', 'amount' => 1000, 'paid_account' => Books::BANK,
            'payment_method' => 'bank', 'payment_reference' => 'FPX-1',
        ]);
        DB::table('invoice_lines')->insert([
            'document_id' => $legacy, 'quantity' => 1, 'unit_price' => 1000, 'description' => 'Sumbangan program',
        ]);
        $this->get('/admin/vouchers/'.$legacy)->assertOk()->assertSee('Sumbangan program')->assertSee('FPX-1');

        $supplier = $this->postJson('/admin/workspace/purchase', [
            'request_id' => (string) Str::uuid(), 'supplier' => 'Pembekal', 'amount' => '12.00', 'items' => ['Peralatan'],
        ])->assertOk()->json('id');
        $this->get('/admin/vouchers/'.$supplier)->assertNotFound();
        $this->postJson('/admin/workspace/payment', ['id' => $supplier, 'paid_on' => today()->toDateString(), 'method' => 'bank'])->assertOk();
        $this->get('/admin/vouchers/'.$supplier)->assertOk()->assertSee('Pembekal')->assertSee('Peralatan');
    }

    public function test_named_bank_accounts_track_qr_receipts_and_do_not_count_internal_transfers_as_income(): void
    {
        $this->actingAs($this->admin());
        $this->patch('/admin/bank-accounts/1100', ['name' => 'Maybank Tabung Am'])->assertRedirect('/admin/bank-accounts');
        $this->post('/admin/bank-accounts', ['name' => 'Bank Islam Program'])->assertRedirect('/admin/bank-accounts');
        $bank = Books::bankAccounts()->where('name', 'Bank Islam Program')->value('code');
        $this->assertNotNull($bank);

        $notes = str_repeat('Kutipan ini diperuntukkan bagi program komuniti. ', 8);
        $form = ['request_id' => (string) Str::uuid(), 'party' => 'Penderma', 'day' => '2024-08-02', 'amount' => '100.00',
            'category' => '4100', 'purpose' => 'Sumbangan program', 'notes' => $notes, 'account' => $bank, 'method' => 'qr'];
        $this->postJson('/admin/workspace/receipt', [...$form, 'method' => 'cash'])->assertUnprocessable();
        $receipt = $this->postJson('/admin/workspace/receipt', $form)->assertOk()->json('url');
        $this->get($receipt)->assertOk()->assertSee('Bank Islam Program')->assertSee(trim($notes))
            ->assertSee('Cetak melintang (A4)')->assertSee('Cetak resit gulung')->assertSee('Jazakumullahu khairan');
        app(Journal::class)->post('2024-08-05', 'Alih ke akaun operasi', [
            ['account_code' => Books::BANK, 'debit' => 2000, 'credit' => 0],
            ['account_code' => $bank, 'debit' => 0, 'credit' => 2000],
        ], 'manual');

        $this->get('/admin/reports/monthly-statement?month=2024-08')->assertOk()
            ->assertSee('Maybank Tabung Am')->assertSee('Bank Islam Program')->assertSee('Kod QR')->assertSee('Pindahan dalaman')
            ->assertViewHas('entries', fn ($entries) => $entries->pluck('received')->all() === [10000, 0])
            ->assertViewHas('closing', 10000);
    }

    public function test_admin_can_manage_an_encrypted_gemini_key_and_test_model_access(): void
    {
        $path = '/admin/settings/ai';
        $this->get($path)->assertRedirect('/admin/login');
        $this->post($path.'/test')->assertRedirect('/admin/login');
        $this->actingAs($this->admin());

        $key = 'fake-gemini-api-key-for-tests';
        $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models?pageSize=1';
        Http::preventStrayRequests()->fake([$endpoint => Http::response(['models' => [['name' => 'models/test']]])]);

        $this->get($path)->assertOk();
        $this->post($path.'/test')->assertSessionHasErrors('gemini_api_key');
        Http::assertNothingSent();

        $this->from($path)->post($path, ['gemini_api_key' => 'invalid key'])
            ->assertSessionHasErrors('gemini_api_key');
        $this->assertNull(session()->getOldInput('gemini_api_key'));

        $this->post($path, ['gemini_api_key' => $key])->assertRedirect($path);
        $encrypted = DB::connection('registry')->table('personal_ai_keys')->where('user_id', auth()->id())->value('ciphertext');
        $this->assertNotSame($key, $encrypted);
        $this->assertSame(auth()->id().':'.$key, Crypt::decryptString($encrypted));
        $this->get($path)->assertOk()->assertSee('Uji Sambungan')->assertDontSee($key)->assertDontSee($encrypted);
        $this->getJson('/admin/workspace/data')->assertOk()->assertDontSee($key)->assertDontSee($encrypted);

        $this->post($path.'/test')->assertRedirect($path)->assertSessionHas('status', 'Sambungan Gemini berjaya.');
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->url() === $endpoint
            && $request->method() === 'GET' && $request->hasHeader('x-goog-api-key', $key)
            && $request->body() === '');

        $this->delete($path)->assertRedirect($path);
        $this->assertDatabaseMissing('personal_ai_keys', ['user_id' => auth()->id()], 'registry');
    }

    public function test_gemini_connection_errors_keep_provider_details_private(): void
    {
        $this->actingAs($this->admin());
        $path = '/admin/settings/ai';
        $this->post($path, ['gemini_api_key' => 'fake-invalid-key'])->assertRedirect($path);
        Http::preventStrayRequests()->fake([
            'https://generativelanguage.googleapis.com/v1beta/models*' =>
                Http::response(['error' => 'Provider detail fake-invalid-key'], 403),
        ]);

        $this->post($path.'/test')->assertRedirect($path)->assertSessionHasErrors('gemini_api_key');
        $this->get($path)->assertOk()->assertSee('Gemini menolak akses')->assertDontSee('fake-invalid-key');

        DB::connection('registry')->table('personal_ai_keys')->where('user_id', auth()->id())->update(['ciphertext' => 'unreadable']);
        $this->post($path.'/test')->assertRedirect($path)->assertSessionHasErrors('gemini_api_key');
        Http::assertSentCount(1);
        $this->get($path)->assertOk()->assertSee('Sila simpan semula kunci API Gemini');
    }

    public function test_monthly_statement_passes_mosque_particulars_and_signatories_to_pdf_only(): void
    {
        $this->post('/admin/settings/statement-signatures', [])->assertRedirect('/admin/login');
        $this->actingAs($this->admin());
        DB::table('settings')->upsert([
            ['key' => 'company', 'value' => 'Masjid Al-Amanah'],
            ['key' => 'workspace', 'value' => json_encode(['co' => [
                'reg' => 'MAS-112', 'addr' => 'Jalan Amanah', 'phone' => '03-1234 5678', 'email' => 'masjid@example.test',
            ]], JSON_THROW_ON_ERROR)],
        ], ['key'], ['value']);

        $this->post('/admin/settings/statement-signatures', [
            'treasurer_name' => 'Aminah Hasan', 'treasurer_position' => 'Bendahari Kehormat',
            'chairperson_name' => 'Ibrahim Omar', 'chairperson_position' => 'Pengerusi Jawatankuasa',
        ])->assertRedirect('/admin/settings/statement-signatures');

        $response = $this->get('/admin/reports/monthly-statement?month=2024-08')->assertOk()
            ->assertSee('data-print>Cetak', false)
            ->assertDontSee('Disediakan oleh')->assertDontSee('Disahkan oleh');
        $this->assertSame(1, preg_match('/<script type="application\/json" id="monthly-statement-pdf-data">(.*?)<\/script>/s',
            $response->getContent(), $match));
        $data = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
        $this->getJson('/admin/reports/monthly-statement?month=2024-08')->assertOk()->assertExactJson($data);
        $this->assertStringEndsWith('/art/mosque.png', $data['logo']);
        $this->assertSame('Masjid Al-Amanah', $data['mosque']);
        $this->assertContains('No. pendaftaran MAS-112', $data['particulars']);
        $this->assertContains('Jalan Amanah', $data['particulars']);
        $this->assertContains('masjid@example.test', $data['particulars']);
        $this->assertSame('01/08/2024 – 31/08/2024', $data['period']);
        $this->assertSame(['Aminah Hasan', 'Bendahari Kehormat'], $data['preparedBy']);
        $this->assertSame(['Ibrahim Omar', 'Pengerusi Jawatankuasa'], $data['verifiedBy']);
    }

    public function test_separate_statements_select_only_their_direction_and_exclude_internal_transfers(): void
    {
        $this->get('/admin/reports/income-statement')->assertRedirect('/admin/login');
        $this->get('/admin/reports/expense-statement')->assertRedirect('/admin/login');
        $this->actingAs($this->admin());
        $journal = app(Journal::class);
        $post = function (string $memo, string $debit, string $credit, int $amount) use ($journal) {
            $journal->post('2024-08-12', $memo, [
                ['account_code' => $debit, 'debit' => $amount, 'credit' => 0],
                ['account_code' => $credit, 'debit' => 0, 'credit' => $amount],
            ], 'manual');
        };
        $post('Kutipan masjid', Books::CASH, Books::SALES, 10000);
        $post('Bil air', Books::PURCHASES, Books::BANK, 4500);
        $post('Pindahan tunai ke bank', Books::BANK, Books::CASH, 2000);

        $this->get('/admin/reports/income-statement?month=2024-08')->assertOk()
            ->assertViewHas('entries', fn ($entries) => $entries->pluck('memo')->all() === ['Kutipan masjid'])
            ->assertSee('Jumlah Pendapatan')->assertSee('Penyata-Pendapatan-2024-08')
            ->assertDontSee('Keluar (RM)')->assertDontSee('Baki Akhir');
        $this->get('/admin/reports/expense-statement?month=2024-08')->assertOk()
            ->assertViewHas('entries', fn ($entries) => $entries->pluck('memo')->all() === ['Bil air'])
            ->assertSee('Jumlah Perbelanjaan')->assertSee('Penyata-Perbelanjaan-2024-08')
            ->assertDontSee('Masuk (RM)')->assertDontSee('Baki Akhir');
    }
}
