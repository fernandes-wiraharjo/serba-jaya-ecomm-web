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
        Schema::create('vouchers', function (Blueprint $table) {
            $table->string('code', 50)->primary();
            $table->text('description')->nullable();
            $table->string('image_disk')->nullable();
            $table->string('image_path')->nullable();
            $table->string('apply_to');
            $table->string('value_type');
            $table->unsignedInteger('value');
            $table->unsignedInteger('max_amount')->nullable();
            $table->unsignedInteger('min_purchase')->nullable();
            $table->unsignedInteger('min_shipping_cost')->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->timestamps();
        });

        Schema::create('voucher_products', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_code', 50);
            $table->foreign('voucher_code')->references('code')->on('vouchers')->cascadeOnDelete();
            $table->foreignId('gf_product_id')->constrained()->restrictOnDelete();
            $table->timestamps();

            $table->unique(['voucher_code', 'gf_product_id']);
        });

        Schema::create('voucher_categories', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_code', 50);
            $table->foreign('voucher_code')->references('code')->on('vouchers')->cascadeOnDelete();
            $table->unsignedInteger('group_id');
            $table->timestamps();

            $table->unique(['voucher_code', 'group_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('voucher_categories');
        Schema::dropIfExists('voucher_products');
        Schema::dropIfExists('vouchers');
    }
};
