<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Hash;

final class StallPosTest extends TestCase
{
    use RefreshDatabase;

    public function test_point_of_sale_routes_are_disabled(): void
    {
        $admin = User::create([
            'name' => 'Treasurer', 'email' => 'admin@example.test', 'password' => Hash::make('a long test password'),
        ]);

        $this->get('/pos')->assertNotFound();
        $this->get('/pos/login')->assertNotFound();
        $this->actingAs($admin)->postJson('/pos/sales', [])->assertNotFound();
        $this->get('/admin/pos-staff')->assertNotFound();
        $this->get('/admin/mobile')->assertOk();
    }
}
