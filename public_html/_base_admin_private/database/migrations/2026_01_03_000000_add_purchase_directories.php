<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workspace_purchase_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 40);
            $table->string('lookup', 40)->unique();
        });
        Schema::create('workspace_suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->string('lookup', 160)->unique();
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
        });

        foreach (['Other', 'Plants', 'Pots', 'Tools', 'Packaging'] as $name) {
            DB::table('workspace_purchase_categories')->insert(['name' => $name, 'lookup' => Str::lower($name)]);
        }
        foreach (DB::table('workspace_purchases')->distinct()->pluck('category') as $name) {
            DB::table('workspace_purchase_categories')->insertOrIgnore(['name' => $name, 'lookup' => Str::lower($name)]);
        }
        DB::table('documents')->where('kind', 'supplier')->select('id', 'party')->chunkById(200, function ($documents) {
            foreach ($documents as $document) {
                DB::table('workspace_suppliers')->insertOrIgnore([
                    'name' => $document->party, 'lookup' => Str::lower($document->party),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workspace_suppliers');
        Schema::dropIfExists('workspace_purchase_categories');
    }
};
