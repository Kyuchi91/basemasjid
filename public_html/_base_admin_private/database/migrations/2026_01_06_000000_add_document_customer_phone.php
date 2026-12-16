<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['documents', 'workspace_quotes'] as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->string('customer_phone', 40)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['documents', 'workspace_quotes'] as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropColumn('customer_phone');
            });
        }
    }
};
