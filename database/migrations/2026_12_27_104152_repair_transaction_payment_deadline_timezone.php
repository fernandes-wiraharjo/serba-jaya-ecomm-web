<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('transactions') || ! Schema::hasColumn('transactions', 'payment_deadline_at')) {
            return;
        }

        DB::table('transactions')
            ->orderBy('id')
            ->each(function (object $transaction): void {
                if ($transaction->created_at === null || $transaction->payment_deadline_at === null) {
                    return;
                }

                $createdAt = CarbonImmutable::parse((string) $transaction->created_at, 'UTC');
                $deadlineAt = CarbonImmutable::parse((string) $transaction->payment_deadline_at, 'UTC');

                if ($deadlineAt->lessThanOrEqualTo($createdAt->addHours(2))) {
                    return;
                }

                DB::table('transactions')
                    ->where('id', $transaction->id)
                    ->update([
                        'payment_deadline_at' => $deadlineAt->subHours(7)->format('Y-m-d H:i:s'),
                    ]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('transactions') || ! Schema::hasColumn('transactions', 'payment_deadline_at')) {
            return;
        }

        DB::table('transactions')
            ->orderBy('id')
            ->each(function (object $transaction): void {
                if ($transaction->created_at === null || $transaction->payment_deadline_at === null) {
                    return;
                }

                $createdAt = CarbonImmutable::parse((string) $transaction->created_at, 'UTC');
                $deadlineAt = CarbonImmutable::parse((string) $transaction->payment_deadline_at, 'UTC');
                $jakartaWallClock = $deadlineAt->addHours(7);

                if ($jakartaWallClock->lessThanOrEqualTo($createdAt->addHours(2))) {
                    return;
                }

                DB::table('transactions')
                    ->where('id', $transaction->id)
                    ->update([
                        'payment_deadline_at' => $jakartaWallClock->format('Y-m-d H:i:s'),
                    ]);
            });
    }
};
