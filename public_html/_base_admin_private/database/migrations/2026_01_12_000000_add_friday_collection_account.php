<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $accounts = DB::table('accounts');
        $code = (clone $accounts)->where('name', 'Kutipan Jumaat')->where('type', 'income')->value('code');
        if ($code === null) {
            $candidate = 4200;
            while ((clone $accounts)->where('code', (string) $candidate)->exists()) {
                $candidate++;
            }
            $code = (string) $candidate;
            $accounts->insert(['code' => $code, 'name' => 'Kutipan Jumaat', 'type' => 'income']);
        }

        DB::table('settings')->updateOrInsert(['key' => 'friday_collection_account'], ['value' => $code]);
    }

    public function down(): void
    {
        DB::table('settings')->where('key', 'friday_collection_account')->delete();
    }
};
