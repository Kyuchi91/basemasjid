<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workspace_products', function (Blueprint $table) {
            $table->boolean('pos_variable_price')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('workspace_products', function (Blueprint $table) {
            $table->dropColumn('pos_variable_price');
        });
    }
};
