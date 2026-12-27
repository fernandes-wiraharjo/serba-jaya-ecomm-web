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
        if (
            Schema::hasTable('transaction_payment_confirmations')
            && Schema::hasColumn('transactions', 'payment_proof_path')
        ) {
            $now = now();

            DB::table('transactions')
                ->whereNotNull('payment_proof_path')
                ->where('payment_proof_path', '!=', '')
                ->orderBy('id')
                ->each(function (object $transaction) use ($now): void {
                    $alreadyStored = DB::table('transaction_payment_confirmations')
                        ->where('transaction_id', $transaction->id)
                        ->where('payment_proof_path', $transaction->payment_proof_path)
                        ->exists();

                    if ($alreadyStored) {
                        return;
                    }

                    DB::table('transaction_payment_confirmations')->insert([
                        'transaction_id' => $transaction->id,
                        'admin_id' => null,
                        'admin_name' => null,
                        'decision' => 'pending',
                        'reason' => null,
                        'payment_proof_disk' => $transaction->payment_proof_disk ?: 'public',
                        'payment_proof_path' => $transaction->payment_proof_path,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                });
        }

        if (Schema::hasColumn('transactions', 'payment_proof_path')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->dropColumn(['payment_proof_disk', 'payment_proof_path']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('transactions', 'payment_proof_path')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->string('payment_proof_disk')->nullable()->after('payment_deadline_at');
                $table->string('payment_proof_path')->nullable()->after('payment_proof_disk');
            });
        }

        if (! Schema::hasTable('transaction_payment_confirmations')) {
            return;
        }

        DB::table('transaction_payment_confirmations')
            ->orderBy('id')
            ->each(function (object $confirmation): void {
                DB::table('transactions')
                    ->where('id', $confirmation->transaction_id)
                    ->update([
                        'payment_proof_disk' => $confirmation->payment_proof_disk,
                        'payment_proof_path' => $confirmation->payment_proof_path,
                    ]);
            });
    }
};
