<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 16)->default('admin');
            $table->boolean('pos_enabled')->default(true);
        });
        Schema::table('documents', function (Blueprint $table) {
            $table->unsignedBigInteger('pos_user_id')->nullable();
            $table->index('pos_user_id');
        });
    }

    public function down(): void
    {
        if (DB::table('users')->where('role', 'pos')->exists()) {
            throw new RuntimeException('Keep this migration while cashier accounts exist.');
        }
        Schema::table('documents', function (Blueprint $table) {
            $table->dropIndex(['pos_user_id']);
            $table->dropColumn('pos_user_id');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'pos_enabled']);
        });
    }
};
