<?php

namespace Tests;

use App\Domain\Books;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

final class TreasuryCategoriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_categories_share_their_ledger_account_and_keep_their_statement_labels(): void
    {
        $workspace = '/admin/workspace/';
        $this->postJson($workspace.'treasury-category', [])->assertUnauthorized();
        $this->signIn();

        $utility = DB::table('accounts')->where('name', 'Bil dan Utiliti')->value('code');
        $electricity = $this->category('Bil Elektrik');
        $water = $this->category('Bil Air');
        $this->assertNotNull($utility);
        $this->assertSame($utility, $electricity->account_code);
        $this->assertSame($utility, $water->account_code);

        $input = ['type' => 'expense', 'name' => 'Bil Internet', 'account_code' => $utility];
        $accountCount = DB::table('accounts')->count();
        $this->postJson($workspace.'treasury-category', [...$input, 'type' => 'income'])->assertUnprocessable();
        $this->postJson($workspace.'treasury-category', $input)->assertOk();
        $this->postJson($workspace.'treasury-category', [...$input, 'name' => 'bil  INTERNET'])->assertUnprocessable();
        $this->postJson($workspace.'treasury-category', [
            'type' => 'income', 'name' => 'Sumbangan Jemaah', 'account_code' => '4100',
        ])->assertOk();
        $this->assertDatabaseCount('accounts', $accountCount);

        $form = ['party' => 'Pembekal', 'day' => '2024-08-09', 'amount' => '30.00', 'method' => 'cash'];
        $request = [...$form, 'request_id' => (string) Str::uuid(), 'category_id' => $this->category('Bil Internet')->id];
        $this->postJson($workspace.'receipt', $request)->assertUnprocessable();
        $this->postJson($workspace.'expense', [...$request, 'category' => '5900'])->assertUnprocessable();
        $response = $this->postJson($workspace.'expense', $request)->assertOk()->json();
        $this->postJson($workspace.'expense', $request)->assertOk()->assertExactJson($response);
        $this->postJson($workspace.'expense', [
            ...$form, 'request_id' => (string) Str::uuid(), 'category_id' => $water->id, 'purpose' => 'Untuk bulan Ogos',
        ])->assertOk();
        $this->assertDatabaseCount('document_treasury_categories', 2);
        $this->assertDatabaseCount('journals', 2);

        $reports = app(Books::class)->reports('2024-08-01', '2024-08-31')->keyBy('code');
        $this->assertSame(6000, (int) $reports[$utility]->activity);
        $this->getJson('/admin/reports/expense-statement?month=2024-08')->assertOk()
            ->assertJsonPath('totalPaid', '60.00')->assertSee('Bil Internet')->assertSee('Bil Air');
        $this->getJson('/admin/transactions?month=2024-08')->assertOk()
            ->assertJsonPath('rows.0.category', 'Bil Air')->assertJsonPath('rows.1.category', 'Bil Internet');
        $this->getJson($workspace.'data')->assertOk()
            ->assertJsonPath('expenses.0.category', 'Bil Air')
            ->assertJsonPath('expenses.0.purpose', 'Untuk bulan Ogos')
            ->assertJsonPath('expenses.1.purpose', 'Bil Internet');
    }

    public function test_friday_category_and_existing_friday_entries_use_the_same_report_account(): void
    {
        $this->signIn();

        $friday = $this->category('Kutipan Jumaat');
        $account = app(Books::class)->fridayCollectionAccount();
        $this->assertSame($account, $friday->account_code);
        $this->postJson('/admin/workspace/treasury-category', [
            'type' => 'income', 'name' => 'Derma lain', 'account_code' => $account,
        ])->assertUnprocessable();

        $form = ['party' => 'Jemaah', 'amount' => '10.00', 'method' => 'cash'];
        $this->postJson('/admin/workspace/receipt', [
            ...$form, 'day' => '2024-08-09', 'request_id' => (string) Str::uuid(),
            'category' => $account, 'purpose' => 'Kutipan sedia ada',
        ])->assertOk();
        $this->postJson('/admin/workspace/receipt', [
            ...$form, 'day' => '2024-08-16', 'request_id' => (string) Str::uuid(), 'category_id' => $friday->id,
        ])->assertOk();
        $this->postJson('/admin/workspace/receipt', [
            ...$form, 'day' => '2024-08-16', 'request_id' => (string) Str::uuid(), 'category_id' => $this->category('Derma MEPS')->id,
        ])->assertOk();

        $this->getJson('/admin/reports/friday-collections?month=2024-08')->assertOk()
            ->assertJsonPath('totalReceived', '20.00')
            ->assertJsonPath('entries.1.2', '10.00')
            ->assertJsonPath('entries.2.2', '10.00');
        $this->getJson('/admin/workspace/data')->assertOk()->assertJsonPath('receipts.2.category', null);
        $this->assertDatabaseCount('document_treasury_categories', 2);
    }

    private function signIn(): void
    {
        $this->actingAs(User::create([
            'name' => 'Admin', 'email' => 'treasury-categories@example.test', 'password' => Hash::make('Local password'),
        ]));
    }

    private function category(string $name): object
    {
        return DB::table('treasury_categories')->where('name', $name)->first();
    }
}
