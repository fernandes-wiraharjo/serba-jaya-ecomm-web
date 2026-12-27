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
        Schema::table('carts', function (Blueprint $table) {
            $table->string('fulfillment')->nullable()->after('reward_points');
            $table->foreignUlid('address_id')->nullable()->after('fulfillment')->constrained()->nullOnDelete();
            $table->string('shipping_method')->nullable()->after('address_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('carts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('address_id');
            $table->dropColumn(['fulfillment', 'shipping_method']);
        });
    }
};
