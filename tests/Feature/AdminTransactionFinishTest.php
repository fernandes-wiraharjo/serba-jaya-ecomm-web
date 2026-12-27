<?php

namespace Tests\Feature;

use App\Enums\CartFulfillment;
use App\Enums\TransactionStatus;
use App\Models\Admin;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTransactionFinishTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_finish_an_order(): void
    {
        Admin::factory()->create();
        $transaction = Transaction::factory()->shipped()->create([
            'order_number' => 'SJ-20261227-0001',
        ]);

        $this->post(route('admin.transactions.finish', $transaction))
            ->assertRedirect(route('admin.login'));

        $this->assertSame(TransactionStatus::Shipped, $transaction->fresh()->status);
    }

    public function test_admin_sees_the_finish_button_under_the_sent_step(): void
    {
        $admin = Admin::factory()->create();
        $transaction = Transaction::factory()->shipped()->create([
            'order_number' => 'SJ-20261227-0001',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.transactions.show', $transaction))
            ->assertOk()
            ->assertSee('Pesanan dikirim')
            ->assertSee('Tandai selesai')
            ->assertSee('shadow-lg shadow-amber-400/50', false)
            ->assertSee('data-confirm-button="Ya, tandai selesai"', false)
            ->assertSeeInOrder(['Pesanan dikirim', 'Tandai selesai', 'Pesanan selesai']);
    }

    public function test_admin_can_finish_a_shipped_order(): void
    {
        $this->travelTo('2026-12-27 12:30:00');

        $admin = Admin::factory()->create();
        $transaction = Transaction::factory()->shipped()->create([
            'order_number' => 'SJ-20261227-0001',
            'payment_deadline_at' => '2026-12-27 10:11:10',
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.transactions.finish', $transaction))
            ->assertRedirect(route('admin.transactions.show', $transaction))
            ->assertSessionHas('success', 'Pesanan ditandai selesai.');

        $transaction->refresh();

        $this->assertSame(TransactionStatus::Finished, $transaction->status);
        $this->assertSame('2026-12-27 10:11:10', $transaction->payment_deadline_at?->utc()->format('Y-m-d H:i:s'));

        $this->actingAs($admin, 'admin')
            ->get(route('admin.transactions.show', $transaction))
            ->assertOk()
            ->assertSee('Selesai')
            ->assertDontSee('Tandai selesai')
            ->assertSee('27 Des 2026, 17.11');
    }

    public function test_admin_can_finish_a_pickup_order_that_is_ready(): void
    {
        $admin = Admin::factory()->create();
        $transaction = Transaction::factory()->readyForPickup()->create([
            'order_number' => 'SJ-20261227-0002',
            'fulfillment' => CartFulfillment::Pickup,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.transactions.show', $transaction))
            ->assertOk()
            ->assertSee('Siap diambil')
            ->assertSee('Tandai selesai')
            ->assertSee('shadow-lg shadow-amber-400/50', false);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.transactions.finish', $transaction))
            ->assertRedirect(route('admin.transactions.show', $transaction))
            ->assertSessionHas('success', 'Pesanan ditandai selesai.');

        $this->assertSame(TransactionStatus::Finished, $transaction->fresh()->status);
    }

    public function test_admin_cannot_finish_an_order_that_has_not_been_sent(): void
    {
        $admin = Admin::factory()->create();
        $transaction = Transaction::factory()->paymentConfirmed()->create([
            'order_number' => 'SJ-20261227-0003',
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.transactions.finish', $transaction))
            ->assertRedirect(route('admin.transactions.show', $transaction))
            ->assertSessionHas('error', 'Pesanan ini belum bisa ditandai selesai.');

        $this->assertSame(TransactionStatus::PaymentConfirmed, $transaction->fresh()->status);
    }
}
