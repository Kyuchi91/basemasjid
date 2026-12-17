<?php

namespace Tests;

use App\Domain\Books;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

final class TreasuryChangesTest extends TestCase
{
    use RefreshDatabase;

    private const PATH = '/admin/workspace/';

    public function test_edit_moves_a_receipt_between_periods_and_keeps_its_document_number(): void
    {
        $this->getJson(self::PATH.'treasury/1')->assertUnauthorized();
        $user = $this->signIn();
        $friday = DB::table('treasury_categories')->where('name', 'Kutipan Jumaat')->value('id');
        $receipt = $this->postJson(self::PATH.'receipt', $this->form([
            'category_id' => $friday, 'party' => 'Jemaah', 'day' => '2024-08-02', 'amount' => '100.00',
        ]))->assertOk()->json();
        $id = DB::table('customer_receipts')->where('id', $receipt['id'])->value('document_id');
        $journal = DB::table('journals')->where('document_id', $id)->value('id');
        $original = $this->getJson(self::PATH.'treasury/'.$id)->assertOk()
            ->assertJsonPath('number', $receipt['number'])->assertJsonPath('category_id', $friday)->json();

        $edit = $this->form([
            'id' => $id, 'version' => $original['version'], 'party' => 'Kutipan Jemaah',
            'day' => '2024-09-06', 'amount' => '125.50', 'category_id' => $friday,
            'method' => 'bank', 'account' => Books::BANK, 'payment_reference' => 'REF-49', 'notes' => 'Pindahan',
        ]);
        $this->postJson(self::PATH.'treasury-edit', $edit)->assertOk();
        $this->postJson(self::PATH.'treasury-edit', $edit)->assertUnprocessable()->assertJsonValidationErrors('version');
        $this->assertDatabaseCount('journals', 1);
        $this->assertDatabaseCount('journal_lines', 2);
        $this->assertDatabaseHas('journals', ['id' => $journal, 'document_id' => $id, 'posted_on' => '2024-09-06']);
        $this->assertDatabaseHas('journal_lines', ['journal_id' => $journal, 'account_code' => Books::BANK, 'debit' => 12550]);
        $this->assertDatabaseHas('treasury_history', ['document_id' => $id, 'user_id' => $user->id, 'action' => 'edit']);
        $this->get($receipt['url'])->assertOk()->assertSee($receipt['number'])->assertSee('125.50')->assertSee('Kutipan Jemaah');
        $this->getJson('/admin/transactions?month=2024-08')->assertOk()->assertJsonCount(0, 'rows');
        $this->getJson('/admin/transactions?month=2024-09')->assertOk()->assertJsonPath('rows.0.editable_id', $id);
        $this->getJson('/admin/reports/friday-collections?month=2024-08')->assertOk()->assertJsonPath('totalReceived', '0.00');
        $this->getJson('/admin/reports/friday-collections?month=2024-09')->assertOk()->assertJsonPath('totalReceived', '125.50');
    }

    public function test_edit_accepts_a_legacy_account_and_delete_removes_the_posting_once(): void
    {
        $user = $this->signIn();
        $form = $this->form(['category' => '5900', 'party' => 'Kontraktor', 'amount' => '300.00']);
        $voucher = $this->postJson(self::PATH.'expense', $form)->assertOk()->json();
        $id = $voucher['id'];
        $original = $this->getJson(self::PATH.'treasury/'.$id)->assertOk()
            ->assertJsonPath('category_id', null)->assertJsonPath('category', '5900')->json();
        $edit = [...$form, 'id' => $id, 'version' => $original['version'], 'amount' => '275.00'];
        $this->postJson(self::PATH.'treasury-edit', $edit)->assertOk();
        $this->get($voucher['url'])->assertOk()->assertSee($voucher['number'])->assertSee('275.00');

        $this->postJson(self::PATH.'treasury-delete', ['id' => $id, 'version' => $original['version']])
            ->assertUnprocessable()->assertJsonValidationErrors('version');
        $version = $this->getJson(self::PATH.'treasury/'.$id)->assertOk()->json('version');
        $delete = ['id' => $id, 'version' => $version];
        $this->postJson(self::PATH.'treasury-delete', $delete)->assertOk();
        $this->postJson(self::PATH.'treasury-delete', $delete)->assertOk();
        $this->postJson(self::PATH.'expense', $form)->assertUnprocessable()->assertJsonValidationErrors('request_id');
        $this->get($voucher['url'])->assertNotFound();
        $this->assertDatabaseCount('documents', 0);
        $this->assertDatabaseCount('journals', 0);
        $this->assertDatabaseCount('journal_lines', 0);
        $this->assertDatabaseCount('treasury_history', 2);
        $snapshot = DB::table('treasury_history')->where('document_id', $id)->where('action', 'delete')->first();
        $this->assertSame($user->id, $snapshot->user_id);
        $this->assertSame(27500, json_decode($snapshot->snapshot, true, 512, JSON_THROW_ON_ERROR)['document']['amount']);
        $this->getJson('/admin/reports/expense-statement?month=2024-08')->assertOk()->assertJsonPath('totalPaid', '0.00');
    }

    public function test_supplier_documents_cannot_be_deleted_from_treasury(): void
    {
        $this->signIn();
        $id = $this->postJson(self::PATH.'purchase', [
            'request_id' => (string) Str::uuid(), 'supplier' => 'Pembekal', 'amount' => '12.00', 'items' => ['Alat'],
        ])->assertOk()->json('id');
        $this->postJson(self::PATH.'payment', [
            'id' => $id, 'paid_on' => today()->toDateString(), 'method' => 'cash',
        ])->assertOk();

        $this->getJson(self::PATH.'treasury/'.$id)->assertNotFound();
        $this->postJson(self::PATH.'treasury-delete', ['id' => $id, 'version' => str_repeat('0', 64)])->assertNotFound();
        $this->get('/admin/vouchers/'.$id)->assertOk();
    }

    private function signIn(): User
    {
        $user = User::create([
            'name' => 'Bendahari', 'email' => 'changes@example.test', 'password' => Hash::make('Local password'),
        ]);
        $this->actingAs($user);

        return $user;
    }

    private function form(array $fields): array
    {
        return $fields + ['request_id' => (string) Str::uuid(), 'party' => 'Penerima', 'day' => '2024-08-02',
            'amount' => '100.00', 'method' => 'cash', 'purpose' => 'Urusan masjid'];
    }
}
