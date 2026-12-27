<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transaction_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('transaction_id')->constrained()->cascadeOnDelete();
            $table->foreignId('gf_product_id')->constrained()->restrictOnDelete();
            $table->string('code', 64)->nullable();
            $table->string('name');
            $table->string('image_url')->nullable();
            $table->string('unit');
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_price');
            $table->unsignedBigInteger('unit_promo_price')->nullable();
            $table->unsignedBigInteger('line_total');
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transaction_items');
    }
};
