<?php

namespace Tests;

use Illuminate\Support\Facades\Hash;

final class StallPosTest extends SharedTestCase
{
    public function test_point_of_sale_routes_are_disabled(): void
    {
        $admin = $this->accountingAdmin([
            'name' => 'Treasurer', 'email' => 'admin@example.test', 'password' => Hash::make('a long test password'),
        ]);

        $this->get('/pos')->assertNotFound();
        $this->get('/pos/login')->assertNotFound();
        $this->actingAs($admin)->postJson('/pos/sales', [])->assertNotFound();
        $this->get('/admin/pos-staff')->assertNotFound();
        $this->get('/admin/mobile')->assertOk();
    }
}
