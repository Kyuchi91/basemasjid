<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

final class StallPosTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_isolation_idempotent_sale_and_stock(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => Hash::make('a long test password')]);
        $cashier = $this->cashier('first@example.test');
        $other = $this->cashier('second@example.test');
        $product = DB::table('workspace_products')->insertGetId(['name' => 'Teh ais', 'price' => 250, 'stock' => 3]);

        $this->get('/pos')->assertRedirect(route('pos.login'));
        $this->actingAs($admin)->get('/pos')->assertOk()->assertSee('Ke Admin');
        $this->actingAs($cashier)->get('/admin/workspace/data')->assertForbidden();
        $this->actingAs($cashier)->get('/admin/pos-staff')->assertForbidden();

        $data = ['request_id' => (string) Str::uuid(), 'method' => 'cash', 'expected_total' => 500,
            'cash_received' => 1000, 'items' => [['product_id' => $product, 'quantity' => 2]]];
        $this->postJson('/pos/sales', array_replace($data, ['expected_total' => 450]))->assertUnprocessable();
        $this->postJson('/pos/sales', array_replace($data, ['cash_received' => 100]))->assertUnprocessable();
        $receipt = $this->postJson('/pos/sales', $data)->assertOk()->json();
        $this->postJson('/pos/sales', $data)->assertOk()->assertExactJson($receipt);
        $this->assertDatabaseHas('workspace_products', ['id' => $product, 'stock' => 1]);
        $this->assertDatabaseCount('journals', 1);
        $this->assertDatabaseCount('customer_receipts', 1);
        $this->assertDatabaseHas('documents', ['kind' => 'sale', 'pos_user_id' => $cashier->id, 'amount' => 500]);
        DB::table('settings')->updateOrInsert(['key' => 'company'], ['value' => 'Gerai Ujian']);
        DB::table('settings')->updateOrInsert(['key' => 'workspace'], [
            'value' => json_encode(['co' => ['name' => 'Gerai Ujian', 'addr' => 'Jalan Ujian']]),
        ]);
        $this->get($receipt['receipt_url'])->assertOk()->assertSee($receipt['number'])
            ->assertSee('Gerai Ujian')->assertSee('Jalan Ujian');
        $this->actingAs($other)->get($receipt['receipt_url'])->assertNotFound();
        $this->postJson('/pos/sales', $data)->assertUnprocessable();

        $cashier->pos_enabled = false;
        $cashier->save();
        $this->actingAs($cashier)->postJson('/pos/sales', $data)->assertForbidden();

        $this->actingAs($admin)->postJson('/pos/sales', array_replace($data, [
            'request_id' => (string) Str::uuid(), 'expected_total' => 250,
            'items' => [['product_id' => $product, 'quantity' => 1]],
        ]))->assertOk();
        $this->assertDatabaseHas('documents', ['kind' => 'sale', 'pos_user_id' => $admin->id, 'amount' => 250]);
    }

    public function test_admin_can_create_cashier_and_cashier_can_only_use_pos_login(): void
    {
        $pass = 'a long test password';
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => Hash::make($pass)]);
        $this->actingAs($admin)->post('/admin/pos-staff', [
            'name' => 'Cashier', 'email' => 'STAFF@example.test', 'password' => $pass, 'password_confirmation' => $pass,
        ])->assertRedirect(route('pos.staff'));
        $this->assertDatabaseHas('users', ['email' => 'staff@example.test', 'role' => 'pos', 'pos_enabled' => true]);
        $this->post('/admin/logout')->assertRedirect(route('login'));
        $this->post('/admin/login', ['email' => 'staff@example.test', 'password' => $pass])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/pos/login', ['email' => 'staff@example.test', 'password' => $pass])->assertRedirect(route('pos.home'));
        $this->assertAuthenticated();
    }

    public function test_variable_price_is_per_product_and_per_line(): void
    {
        $cashier = $this->cashier('cashier@example.test');
        $variable = DB::table('workspace_products')->insertGetId([
            'name' => 'Nasi campur', 'price' => 600, 'stock' => 3, 'pos_variable_price' => true,
        ]);
        $fixed = DB::table('workspace_products')->insertGetId(['name' => 'Teh ais', 'price' => 250, 'stock' => 3]);
        $this->actingAs($cashier);
        $sale = ['request_id' => (string) Str::uuid(), 'method' => 'qr', 'expected_total' => 1600,
            'items' => [
                ['product_id' => $variable, 'quantity' => 1, 'unit_price' => 750],
                ['product_id' => $variable, 'quantity' => 1, 'unit_price' => 850],
            ]];
        $this->postJson('/pos/sales', array_replace($sale, ['items' => [
            ['product_id' => $fixed, 'quantity' => 1, 'unit_price' => 1600],
        ]]))->assertUnprocessable();
        $this->postJson('/pos/sales', array_replace($sale, ['items' => [
            ['product_id' => $variable, 'quantity' => 1],
        ]]))->assertUnprocessable();
        $recorded = $this->postJson('/pos/sales', $sale)->assertOk()->json();
        $this->postJson('/pos/sales', $sale)->assertOk()->assertExactJson($recorded);
        $this->assertDatabaseHas('workspace_products', ['id' => $variable, 'stock' => 1]);
        $this->assertDatabaseHas('documents', ['kind' => 'sale', 'amount' => 1600]);
        $this->assertDatabaseHas('invoice_lines', ['product_name' => 'Nasi campur', 'unit_price' => 750]);
        $this->assertDatabaseHas('invoice_lines', ['product_name' => 'Nasi campur', 'unit_price' => 850]);
    }

    public function test_admin_quick_sale_accepts_an_override_for_variable_products(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'owner@example.test', 'password' => Hash::make('a long test password')]);
        $product = DB::table('workspace_products')->insertGetId([
            'name' => 'Nasi campur', 'price' => 650, 'stock' => 3, 'pos_variable_price' => true,
        ]);
        $sale = [
            'method' => 'cash', 'expected_total' => 825,
            'request_id' => (string) Str::uuid(),
            'items' => [['product_id' => $product, 'quantity' => 1, 'unit_price' => 825]],
        ];
        $this->actingAs($admin)->postJson('/admin/workspace/quick-sale', $sale)->assertOk();
        $this->assertDatabaseHas('invoice_lines', ['product_name' => 'Nasi campur', 'unit_price' => 825]);
        $this->assertDatabaseHas('workspace_products', ['id' => $product, 'stock' => 2, 'price' => 650]);
    }

    private function cashier(string $email): User
    {
        $user = new User(['name' => 'Cashier', 'email' => $email, 'password' => Hash::make('a long test password')]);
        $user->role = 'pos';
        $user->save();
        return $user;
    }
}
