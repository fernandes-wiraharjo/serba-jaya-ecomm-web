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
        Schema::create('gf_product_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gf_product_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('description')->nullable();
            $table->string('category', 100)->nullable();
            $table->string('kind', 100)->nullable();
            $table->string('weight', 50)->nullable();
            $table->unsignedBigInteger('member_price')->nullable();
            $table->unsignedInteger('reward_points')->default(0);
            $table->string('image_disk')->nullable();
            $table->string('image_path')->nullable();
            $table->timestamps();
        });

        Schema::create('gf_product_quantity_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gf_product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('min_quantity');
            $table->unsignedInteger('max_quantity')->nullable();
            $table->unsignedBigInteger('amount');
            $table->timestamps();

            $table->index(['gf_product_id', 'min_quantity']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gf_product_quantity_prices');
        Schema::dropIfExists('gf_product_details');
    }
};
