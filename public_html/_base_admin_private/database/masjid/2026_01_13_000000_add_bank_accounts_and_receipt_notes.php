<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->boolean('is_bank')->default(false);
        });
        DB::table('accounts')->where('code', '1100')->update(['is_bank' => true]);

        Schema::table('documents', function (Blueprint $table) {
            $table->text('notes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn('notes');
        });
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropColumn('is_bank');
        });
    }
};
