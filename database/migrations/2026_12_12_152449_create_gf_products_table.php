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
        Schema::create('gf_products', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('name');
            $table->unsignedInteger('group_id')->default(0);
            $table->string('group_name')->default('');
            $table->string('base_unit')->default('');
            $table->integer('stock')->default(0);
            $table->string('status', 32)->nullable();
            $table->timestamps();
        });

        Schema::create('gf_product_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gf_product_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->unsignedInteger('gf_unit_id')->nullable();
            $table->string('name');
            $table->unsignedInteger('conversion')->default(1);
            $table->timestamps();

            $table->unique(['gf_product_id', 'position']);
        });

        Schema::create('gf_product_purchase_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gf_product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('gf_unit_id')->nullable();
            $table->string('unit')->default('');
            $table->unsignedInteger('per')->default(1);
            $table->unsignedInteger('currency')->default(1);
            $table->unsignedBigInteger('amount')->default(0);
            $table->timestamps();
        });

        Schema::create('gf_product_sale_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gf_product_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('level');
            $table->unsignedInteger('gf_unit_id')->nullable();
            $table->string('unit')->default('');
            $table->unsignedInteger('per')->default(1);
            $table->unsignedInteger('currency')->default(1);
            $table->unsignedBigInteger('amount')->default(0);
            $table->timestamps();

            $table->unique(['gf_product_id', 'level']);
        });

        Schema::create('gf_promotions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gf_product_id')->constrained()->cascadeOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->unsignedInteger('gf_unit_id')->default(0);
            $table->string('note')->nullable();
            $table->unsignedInteger('discount_percent_1')->default(0);
            $table->unsignedInteger('discount_percent_2')->default(0);
            $table->unsignedInteger('discount_percent_3')->default(0);
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->timestamps();
        });

        Schema::create('gf_promotion_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gf_promotion_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('level');
            $table->unsignedBigInteger('special_price')->default(0);
            $table->unsignedInteger('discount_percent_1')->default(0);
            $table->unsignedInteger('discount_percent_2')->default(0);
            $table->unsignedInteger('discount_percent_3')->default(0);
            $table->timestamps();

            $table->unique(['gf_promotion_id', 'level']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gf_promotion_prices');
        Schema::dropIfExists('gf_promotions');
        Schema::dropIfExists('gf_product_sale_prices');
        Schema::dropIfExists('gf_product_purchase_prices');
        Schema::dropIfExists('gf_product_units');
        Schema::dropIfExists('gf_products');
    }
};
