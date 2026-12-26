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
        Schema::create('shipping_rates', function (Blueprint $table) {
            $table->id();
            $table->decimal('min_km', 8, 2);
            $table->decimal('max_km', 8, 2);
            $table->unsignedInteger('priority_price');
            $table->unsignedInteger('scheduled_price');
            $table->timestamps();

            $table->index(['min_km', 'max_km']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipping_rates');
    }
};
