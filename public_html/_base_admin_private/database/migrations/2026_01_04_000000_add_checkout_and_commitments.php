<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->string('payment_method', 10)->nullable();
            $table->string('payment_reference', 120)->nullable();
        });

        Schema::create('customer_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->unique()->constrained('documents');
            $table->date('received_on');
            $table->unsignedBigInteger('amount');
            $table->string('method', 10);
            $table->string('reference', 120)->nullable();
        });

        Schema::create('workspace_commitments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->unique()->constrained('documents');
            $table->string('supplier', 160);
            $table->string('reference', 120)->nullable();
            $table->string('category', 40);
            $table->text('items');
            $table->unsignedBigInteger('amount');
            $table->string('frequency', 10);
            $table->date('next_due');
            $table->unsignedTinyInteger('anchor_day');
            $table->boolean('active')->default(true);
        });

        DB::table('documents')->where('kind', 'invoice')->whereNotNull('paid_on')->orderBy('id')
            ->chunkById(200, function ($documents) {
                DB::table('customer_receipts')->insert($documents->map(fn ($document) => [
                    'document_id' => $document->id, 'received_on' => $document->paid_on,
                    'amount' => $document->amount, 'method' => $document->paid_account === '1000' ? 'cash' : 'bank',
                    'reference' => null,
                ])->all());
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('workspace_commitments');
        Schema::dropIfExists('customer_receipts');
        Schema::table('documents', fn (Blueprint $table) => $table->dropColumn([
            'discount_amount', 'payment_method', 'payment_reference',
        ]));
    }
};
