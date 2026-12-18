<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('users')->exists() || DB::table('settings')->where('key', 'gemini_api_key')->exists()) {
            throw new LogicException('Independent installations cannot be used as shared ledgers.');
        }
        Schema::drop('users');
    }

    public function down(): void
    {
        throw new LogicException('Shared ledgers do not contain login credentials.');
    }
};
