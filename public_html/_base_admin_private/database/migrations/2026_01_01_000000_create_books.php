<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 40)->primary();
            $table->text('value');
        });
        Schema::create('accounts', function (Blueprint $table) {
            $table->string('code', 12)->primary();
            $table->string('name', 100);
            $table->string('type', 16)->index();
        });
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->uuid('request_id')->unique();
            $table->string('kind', 12);
            $table->string('party', 160);
            $table->string('reference', 120)->nullable();
            $table->date('issued_on');
            $table->date('due_on')->nullable();
            $table->unsignedBigInteger('amount');
            $table->date('paid_on')->nullable();
            $table->string('paid_account', 12)->nullable();
            $table->foreign('paid_account')->references('code')->on('accounts');
            $table->index(['kind', 'paid_on']);
        });
        Schema::create('invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('documents');
            $table->string('description', 160);
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_price');
        });
        Schema::create('journals', function (Blueprint $table) {
            $table->id();
            $table->uuid('request_id')->nullable()->unique();
            $table->foreignId('document_id')->nullable()->constrained('documents');
            $table->string('event', 16);
            $table->date('posted_on')->index();
            $table->string('memo', 255);
            $table->unique(['document_id', 'event']);
        });
        Schema::create('journal_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_id')->constrained('journals');
            $table->string('account_code', 12);
            $table->foreign('account_code')->references('code')->on('accounts');
            $table->unsignedBigInteger('debit');
            $table->unsignedBigInteger('credit');
            $table->index('account_code');
        });

        DB::table('accounts')->insert([
            ['code' => '1000', 'name' => 'Cash', 'type' => 'asset'],
            ['code' => '1100', 'name' => 'Bank', 'type' => 'asset'],
            ['code' => '1200', 'name' => 'Accounts receivable', 'type' => 'asset'],
            ['code' => '1500', 'name' => 'Equipment', 'type' => 'asset'],
            ['code' => '2000', 'name' => 'Accounts payable', 'type' => 'liability'],
            ['code' => '3000', 'name' => 'Owner capital', 'type' => 'equity'],
            ['code' => '4000', 'name' => 'Sales', 'type' => 'income'],
            ['code' => '5000', 'name' => 'Purchases and supplier costs', 'type' => 'expense'],
            ['code' => '5100', 'name' => 'Office expenses', 'type' => 'expense'],
        ]);
    }

    public function down(): void
    {
        foreach (['journal_lines', 'journals', 'invoice_lines', 'documents', 'accounts', 'settings', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
