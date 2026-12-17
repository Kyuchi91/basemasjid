<?php

namespace Tests;

use App\Domain\Books;
use App\Domain\Journal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

final class AnnualTreasuryReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_annual_pack_reconciles_cash_and_bank_and_keeps_category_and_weekly_detail(): void
    {
        $path = '/admin/reports/annual-statement?year=2025';
        $this->getJson($path)->assertUnauthorized();
        $this->actingAs(User::create([
            'name' => 'Bendahari', 'email' => 'annual@example.test', 'password' => Hash::make('Local password'),
        ]));
        DB::table('settings')->updateOrInsert(['key' => 'theme'], ['value' => 'apricot']);

        $journal = app(Journal::class);
        $journal->post('2024-12-31', 'Baki dibawa ke hadapan', [
            ['account_code' => Books::CASH, 'debit' => 12000, 'credit' => 0],
            ['account_code' => Books::BANK, 'debit' => 48000, 'credit' => 0],
            ['account_code' => '3000', 'debit' => 0, 'credit' => 60000],
        ], 'manual');
        $journal->post('2025-01-08', 'Tunai dimasukkan ke bank', [
            ['account_code' => Books::CASH, 'debit' => 0, 'credit' => 8000],
            ['account_code' => Books::BANK, 'debit' => 8000, 'credit' => 0],
        ], 'manual');
        $journal->post('2025-05-30', 'Deposit bank dan caj bank', [
            ['account_code' => Books::CASH, 'debit' => 0, 'credit' => 3500],
            ['account_code' => Books::BANK, 'debit' => 3000, 'credit' => 0],
            ['account_code' => '5900', 'debit' => 500, 'credit' => 0],
        ], 'manual');

        $this->record('receipt', 'Kutipan Jumaat', '2025-01-03', '100.00', 'cash');
        $this->record('receipt', 'Kutipan Jumaat', '2025-02-07', '25.00', 'bank', legacy: true);
        $this->record('receipt', 'Derma MEPS', '2025-02-07', '75.00', 'bank');
        $this->record('expense', 'Bil Elektrik', '2025-01-20', '40.00', 'bank');
        $this->record('expense', 'Bil Air', '2025-05-05', '18.50', 'cash');

        $statement = $this->getJson($path)->assertOk()->assertJsonPath('theme', 'apricot')->json();
        [$summary, $accounts, $income, $expense, $friday] = $statement['tables'];
        $this->assertSame([
            ['Baki awal tahun', '600.00'], ['Jumlah penerimaan', '200.00'], ['Jumlah pembayaran', '63.50'],
            ['Lebihan / (Kurangan) tunai', '136.50'],
        ], $summary['rows']);
        $this->assertSame(['Baki akhir tahun', '736.50'], $summary['total']);
        $this->assertSame([['Tunai di tangan', '120.00', '86.50'], ['Bank', '480.00', '650.00']], $accounts['rows']);
        $this->assertSame('200.00', $income['total'][13]);
        $this->assertSame('63.50', $expense['total'][13]);
        $incomeByCategory = array_column($income['rows'], null, 0);
        $expenseByCategory = array_column($expense['rows'], null, 0);
        $this->assertSame('125.00', $incomeByCategory['Kutipan Jumaat'][13]);
        $this->assertSame('100.00', $incomeByCategory['Kutipan Jumaat'][1]);
        $this->assertSame('25.00', $incomeByCategory['Kutipan Jumaat'][2]);
        $this->assertSame('18.50', $expenseByCategory['Bil Air'][5]);
        $this->assertSame('40.00', $expenseByCategory['Bil Elektrik'][1]);
        $this->assertCount(12, $friday['rows']);
        $this->assertSame('125.00', end($friday['total']));
        $this->getJson('/admin/reports/friday-collections?month=2025-02')->assertOk()
            ->assertJsonPath('totalReceived', end($friday['rows'][1]));
        $this->get($path)->assertOk()
            ->assertSee('Laporan Tahunan 2025')
            ->assertSee('Penyata Kutipan Jumaat Tahunan')
            ->assertSee('data-annual-group="expense"', false);
    }

    private function record(string $operation, string $category, string $day, string $amount, string $method, bool $legacy = false): void
    {
        $mapping = DB::table('treasury_categories')->where('name', $category)->first();
        $this->postJson('/admin/workspace/'.$operation, [
            'request_id' => (string) Str::uuid(), 'party' => 'Penerima', 'purpose' => $category,
            'day' => $day, 'amount' => $amount, 'method' => $method,
            ...($legacy ? ['category' => $mapping->account_code] : ['category_id' => $mapping->id]),
        ])->assertOk();
    }
}
