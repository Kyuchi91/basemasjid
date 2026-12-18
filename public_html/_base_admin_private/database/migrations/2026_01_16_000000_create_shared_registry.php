<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mosques', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 160);
            $table->timestamp('suspended_at')->nullable();
            $table->timestamps();
        });
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('mosque_id')->constrained('mosques');
            $table->string('name', 120);
            $table->string('email')->unique();
            $table->string('phone', 16)->unique();
            $table->timestamp('email_verified_at');
            $table->timestamp('disabled_at')->nullable();
            $table->string('role', 16)->default('admin');
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('activation_keys', function (Blueprint $table) {
            $table->id();
            $table->string('digest', 64)->unique();
            $table->string('email')->index();
            $table->foreignUuid('mosque_id')->nullable()->constrained('mosques');
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->foreignId('used_by')->nullable()->constrained('users');
            $table->timestamp('created_at');
        });
        Schema::create('email_challenges', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('email')->index();
            $table->string('purpose', 12);
            $table->foreignId('activation_id')->nullable()->constrained('activation_keys');
            $table->string('digest', 64);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at')->index();
        });
        Schema::create('personal_ai_keys', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
            $table->text('ciphertext');
            $table->timestamp('updated_at');
        });
    }

    public function down(): void
    {
        throw new LogicException('Restore the shared registry and ledgers together from a backup.');
    }
};
