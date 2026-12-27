<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardUnfinishedTransactionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_counts_transactions_that_need_admin_action_and_ignores_buyer_wait_and_finished_orders(): void
    {
        $admin = Admin::factory()->create();
        Transaction::factory()->create();
        Transaction::factory()->pendingConfirmation()->count(2)->create();
        Transaction::factory()->paymentRejected()->count(3)->create();
        Transaction::factory()->paymentConfirmed()->count(4)->create();
        Transaction::factory()->shipped()->create();
        Transaction::factory()->readyForPickup()->create();
        Transaction::factory()->finished()->count(2)->create();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(route('admin.transactions.index'), false)
            ->assertSeeInOrder([
                'Transaksi perlu tindakan',
                '8',
            ]);
    }

    public function test_dashboard_shows_zero_admin_action_transactions_when_every_order_is_finished_or_waiting_on_the_buyer(): void
    {
        $admin = Admin::factory()->create();
        Transaction::factory()->create();
        Transaction::factory()->paymentRejected()->create();
        Transaction::factory()->finished()->count(2)->create();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeInOrder([
                'Transaksi perlu tindakan',
                '0',
            ]);
    }
}
