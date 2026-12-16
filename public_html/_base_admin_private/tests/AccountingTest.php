<?php

namespace Tests;

use App\Domain\Books;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

final class AccountingTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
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
        $this->get('/admin/reports?to='.$day)->assertOk()->assertSee('224.75')->assertSee('Trial balance');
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
        $this->post('/admin/accounts', ['code' => '5200', 'name' => 'Utilities', 'type' => 'expense'])->assertRedirect('/admin/accounts');
        $this->get('/admin/accounts')->assertOk()->assertSee('Utilities');
        $this->post('/admin/settings', ['company' => 'River Store', 'theme' => 'forest', 'footer' => 'Payment instructions'])->assertRedirect('/admin/settings');
        $this->get('/admin/ledger-overview')->assertOk()->assertSee('River Store')->assertSee('data-theme="forest"', false);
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
}
