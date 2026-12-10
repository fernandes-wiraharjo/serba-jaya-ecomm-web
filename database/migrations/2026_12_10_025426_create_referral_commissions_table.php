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
        Schema::create('referral_commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('balance')->default(0);
            $table->unsignedBigInteger('total_earned')->default(0);
            $table->unsignedBigInteger('total_payouts')->default(0);
            $table->timestamps();
        });

        Schema::create('referral_commissions_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referral_commission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('referral_id')->constrained()->cascadeOnDelete();
            $table->foreignId('referred_user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('transaction_id')->nullable()->unique();
            $table->unsignedBigInteger('sale_amount');
            $table->unsignedBigInteger('commission_amount');
            $table->timestamps();
        });

        Schema::create('referral_payouts_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referral_commission_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount');
            $table->timestamp('paid_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('referral_payouts_history');
        Schema::dropIfExists('referral_commissions_history');
        Schema::dropIfExists('referral_commissions');
    }
};
