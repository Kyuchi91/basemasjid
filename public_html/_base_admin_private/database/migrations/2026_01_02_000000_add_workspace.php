<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workspace_customers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->string('lookup', 160)->unique();
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('address', 400)->nullable();
            $table->string('brn', 100)->nullable();
            $table->string('tin', 100)->nullable();
            $table->string('avatar', 40)->default('');
        });
        Schema::create('workspace_products', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->unsignedBigInteger('price');
            $table->unsignedInteger('stock');
            $table->string('description', 400)->nullable();
            $table->text('image')->nullable();
        });
        Schema::create('workspace_quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('workspace_customers');
            $table->foreignId('invoice_id')->nullable()->unique()->constrained('documents');
            $table->uuid('request_id')->unique();
            $table->date('issued_on');
            $table->date('due_on')->nullable();
            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('tax');
            $table->text('items');
        });
        Schema::create('workspace_purchases', function (Blueprint $table) {
            $table->foreignId('document_id')->primary()->constrained('documents');
            $table->string('category', 40);
            $table->text('items');
        });
        Schema::create('workspace_staff', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->string('position', 160);
            $table->string('pay_type', 1);
            $table->unsignedBigInteger('rate');
            $table->boolean('contributions');
            $table->date('started_on');
            $table->date('ended_on')->nullable();
        });
        Schema::create('workspace_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('workspace_staff');
            $table->date('day');
            $table->unsignedBigInteger('amount');
            $table->unique(['staff_id', 'day']);
        });
        Schema::table('documents', function (Blueprint $table) {
            $table->unsignedBigInteger('tax_amount')->default(0);
        });
        $used = DB::table('accounts')->pluck('code')->flip();
        for ($code = 2100; $used->has((string) $code); $code++) {
            // Preserve any existing account that already uses this code.
        }
        DB::table('accounts')->insert(['code' => (string) $code, 'name' => 'SST payable', 'type' => 'liability']);
        DB::table('settings')->insert(['key' => 'workspace_sst_account', 'value' => (string) $code]);
    }

    public function down(): void
    {
        DB::table('settings')->where('key', 'workspace_sst_account')->delete();
        Schema::table('documents', fn (Blueprint $table) => $table->dropColumn('tax_amount'));
        foreach (['workspace_days', 'workspace_staff', 'workspace_purchases', 'workspace_quotes', 'workspace_products', 'workspace_customers'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
