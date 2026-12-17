<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treasury_history', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('document_id')->index();
            $table->uuid('request_id');
            $table->unsignedBigInteger('user_id');
            $table->string('action', 8);
            $table->text('snapshot');
            $table->timestamp('created_at');
            $table->index(['request_id', 'action']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treasury_history');
    }
};
