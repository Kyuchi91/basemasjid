<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('accounts')->insertOrIgnore([
            ['code' => '4100', 'name' => 'Sumbangan dan Infaq', 'type' => 'income'],
            ['code' => '5900', 'name' => 'Perbelanjaan Masjid', 'type' => 'expense'],
        ]);
    }

    public function down(): void
    {
        // Keep ledger accounts available to journal entries already posted against them.
    }
};
