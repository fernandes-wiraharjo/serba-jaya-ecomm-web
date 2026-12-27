<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id()->from(20000);
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('order_number', 32)->unique();
            $table->string('status', 32);
            $table->string('fulfillment', 32);
            $table->string('shipping_method', 32)->nullable();
            $table->date('scheduled_on')->nullable();
            $table->time('shipping_slot_starts_at')->nullable();
            $table->string('recipient_name')->nullable();
            $table->string('recipient_phone', 20)->nullable();
            $table->string('shipping_address')->nullable();
            $table->string('courier_note')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('pickup_address')->nullable();
            $table->decimal('distance_km', 8, 2)->nullable();
            $table->unsignedBigInteger('merchandise_total');
            $table->unsignedInteger('shipping_cost');
            $table->string('coupon_code', 50)->nullable();
            $table->unsignedInteger('discount_amount')->default(0);
            $table->string('discount_applied_to')->nullable();
            $table->unsignedInteger('reward_points_used')->default(0);
            $table->unsignedInteger('reward_discount')->default(0);
            $table->unsignedBigInteger('payable_amount');
            $table->timestamp('payment_deadline_at');
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['scheduled_on', 'shipping_slot_starts_at', 'status']);
        });

        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            DB::table('sqlite_sequence')->updateOrInsert(
                ['name' => 'transactions'],
                ['seq' => 19999],
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
