<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

final class WorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_assets_can_be_served_by_the_hostinger_rules(): void
    {
        $this->actingAs(User::create(['name' => 'Admin', 'email' => 'assets@example.com',
            'password' => Hash::make('Local test password')]));
        $html = $this->get('/admin')->assertOk()->getContent();
        preg_match_all('~(?:src|href)="(/workspace/[^"?]+)~', $html, $assets);
        $this->assertContains('/workspace/assistant.js', $assets[1]);
        $this->assertContains('/workspace/assistant.css', $assets[1]);

        $webRoot = dirname(base_path());
        preg_match_all('~^RewriteRule (\^workspace/\S+) - \[L\]$~m', file_get_contents($webRoot.'/.htaccess'), $rules);
        foreach ($assets[1] as $path) {
            $this->assertFileExists($webRoot.$path);
            $allowed = array_filter($rules[1], fn ($rule) => preg_match('~'.$rule.'~', ltrim($path, '/')));
            $this->assertNotEmpty($allowed, $path.' must be served as a static asset.');
        }
    }

    public function test_assistant_uses_a_header_button_and_dialog_in_both_workspace_layouts(): void
    {
        $this->actingAs(User::create(['name' => 'Admin', 'email' => 'dialog@example.com',
            'password' => Hash::make('Local test password')]));

        foreach (['/admin', '/admin/mobile'] as $path) {
            $html = $this->get($path)->assertOk()
                ->assertSee('aria-controls="assistant-dialog"', false)
                ->assertSee('<dialog id="assistant-dialog"', false)
                ->assertDontSee('data-nav="assistant"', false)
                ->getContent();
            $this->assertSame(1, substr_count($html, 'data-assistant-open'));
        }
    }

    public function test_workspace_writes_through_to_the_ledger(): void
    {
        $path = '/admin/workspace/';
        $this->getJson($path.'data')->assertUnauthorized();
        $this->actingAs(User::create(['name' => 'Admin', 'email' => 'workspace@example.com',
            'password' => Hash::make('Local test password')]));
        $day = today()->toDateString();
        $this->getJson($path.'data')->assertOk()->assertJsonCount(0, 'orders');

        $template = ['style' => 'banner', 'accent' => '#f5a30b', 'logo' => true, 'bank' => true,
            'disc' => false, 'myi' => false, 'comp' => true, 'days' => 7, 'sst' => 6, 'terms' => 'Pay promptly'];
        $this->postJson($path.'settings', [
            'theme' => 'apricot', 'lang' => 'ms', 'co' => ['name' => 'Test Company'], 'budget' => '150.00',
            'tpl' => ['q' => $template, 'i' => $template], 'notify' => ['email' => true, 'push' => false],
        ])->assertOk();
        $this->getJson($path.'data')->assertOk()->assertJsonPath('settings.theme', 'apricot');
        $this->getJson('/admin/reports/monthly-statement')->assertOk()
            ->assertJsonPath('theme', 'apricot')
            ->assertJsonPath('motif', '/art/statement-zellige.svg?v='.config('app.asset_revision'));
        $this->get('/admin/reports/monthly-statement')->assertOk()->assertSee('data-theme="apricot"', false);

        $this->postJson($path.'customer', ['name' => 'Customer A', 'email' => 'cust@example.com'])->assertOk();
        $product = $this->postJson($path.'product', ['name' => 'A product', 'price' => '25.00', 'stock' => 5])
            ->assertOk()->json('id');
        $quote = ['customer' => 'Customer A', 'request_id' => (string) Str::uuid(),
            'items' => [['id' => $product, 'quantity' => 4]]];
        $this->postJson($path.'quote', $quote)->assertOk()->assertJsonPath('number', 'QUO-00001');
        $this->postJson($path.'quote', $quote)->assertOk()->assertJsonPath('number', 'QUO-00001');
        $this->assertDatabaseCount('journals', 0);
        $this->postJson($path.'invoice', ['id' => 1])->assertOk()->assertJsonPath('number', 'INV-00001');
        $this->postJson($path.'invoice', ['id' => 1])->assertOk()->assertJsonPath('number', 'INV-00001');
        $this->assertDatabaseHas('workspace_products', ['id' => $product, 'stock' => 1]);
        $this->assertDatabaseHas('documents', ['id' => 1, 'amount' => 10600, 'tax_amount' => 600]);
        $this->assertDatabaseHas('journal_lines', ['account_code' => '2100', 'debit' => 0, 'credit' => 600]);

        $this->postJson($path.'quote', array_replace($quote, ['request_id' => (string) Str::uuid()]))->assertOk();
        $this->postJson($path.'invoice', ['id' => 2])->assertUnprocessable();
        $this->assertDatabaseCount('documents', 1);
        $this->assertDatabaseHas('workspace_products', ['id' => $product, 'stock' => 1]);

        $this->postJson($path.'purchase', ['supplier' => 'Supplier A', 'reference' => 'REF-12',
            'request_id' => (string) Str::uuid(), 'amount' => '30.00', 'category' => 'Pots'])->assertOk();
        foreach ([1, 2] as $id) {
            $this->postJson($path.'payment', ['id' => $id, 'paid_on' => $day, 'account' => '1100'])
                ->assertOk()->assertJsonPath('posted', true);
            $this->postJson($path.'payment', ['id' => $id, 'paid_on' => $day, 'account' => '1100'])
                ->assertOk()->assertJsonPath('posted', false);
        }
        $rows = collect($this->getJson($path.'report?from='.$day.'&to='.$day)->assertOk()->json())->keyBy('code');
        $this->assertSame(7600, (int) $rows['1100']['balance']);
        $this->assertSame(0, (int) $rows->sum('balance'));
        $this->assertDatabaseCount('journals', 4);
        $this->getJson($path.'data')->assertOk()->assertJsonPath('purchases.0.reference', 'REF-12')
            ->assertJsonPath('purchases.0.paid', true)->assertJsonPath('settings.lang', 'ms');
    }

    public function test_daily_wage_records_can_be_updated_and_removed(): void
    {
        $this->actingAs(User::create(['name' => 'Admin', 'email' => 'payroll@example.com',
            'password' => Hash::make('Local test password')]));
        $day = today()->toDateString();
        $staff = $this->postJson('/admin/workspace/employee', ['name' => 'Daily Worker', 'position' => 'Picker',
            'pay_type' => 'D', 'rate' => '70.00', 'contributions' => false, 'started_on' => $day])->assertOk()->json('id');
        $data = ['staff_id' => $staff, 'day' => $day, 'amount' => '70.00'];
        $id = $this->postJson('/admin/workspace/day', $data)->assertOk()->json('id');
        $this->postJson('/admin/workspace/day', $data)->assertUnprocessable();
        $this->postJson('/admin/workspace/day-update', ['id' => $id, 'amount' => '75.00'])->assertOk();
        $this->assertDatabaseHas('workspace_days', ['id' => $id, 'amount' => 7500]);
        $this->postJson('/admin/workspace/day-update', ['id' => $id, 'remove' => true])->assertOk();
        $this->assertDatabaseCount('workspace_days', 0);
    }
}
