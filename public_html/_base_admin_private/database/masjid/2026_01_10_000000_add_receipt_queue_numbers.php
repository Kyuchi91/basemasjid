<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receipt_queue_sequences', function (Blueprint $table) {
            $table->date('day')->primary();
            $table->unsignedInteger('last_number');
        });

        Schema::table('customer_receipts', function (Blueprint $table) {
            $table->unsignedInteger('queue_number')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('customer_receipts', function (Blueprint $table) {
            $table->dropColumn('queue_number');
        });

        Schema::dropIfExists('receipt_queue_sequences');
    }
};
