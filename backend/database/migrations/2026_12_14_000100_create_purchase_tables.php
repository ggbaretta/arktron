<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->char('cpf', 11)->unique();
            $table->timestampsTz();

            $table->index('email');
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_normalized')->unique();
            $table->timestampsTz();
        });

        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 64)->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->timestampTz('purchased_at');
            $table->bigInteger('amount_cents');
            $table->bigInteger('discount_cents');
            $table->bigInteger('items_total_cents');
            $table->text('notes')->nullable();
            $table->string('source', 32);
            $table->timestampsTz();

            $table->index('purchased_at');
            $table->index('amount_cents');
        });

        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->integer('quantity');
            $table->bigInteger('unit_price_cents');
            $table->bigInteger('total_cents');

            $table->index('product_id');
        });

        DB::statement('ALTER TABLE purchases ADD CONSTRAINT purchases_amounts_non_negative CHECK (amount_cents >= 0 AND discount_cents >= 0 AND items_total_cents >= 0)');
        DB::statement('ALTER TABLE purchase_items ADD CONSTRAINT purchase_items_quantity_positive CHECK (quantity > 0 AND unit_price_cents >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_items');
        Schema::dropIfExists('purchases');
        Schema::dropIfExists('products');
        Schema::dropIfExists('customers');
    }
};
