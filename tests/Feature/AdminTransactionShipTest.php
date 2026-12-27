<?php

namespace Tests\Feature;

use App\Enums\CartFulfillment;
use App\Enums\TransactionStatus;
use App\Models\Admin;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTransactionShipTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_ship_an_order(): void
    {
        Admin::factory()->create();
        $transaction = Transaction::factory()->paymentConfirmed()->create([
            'order_number' => 'SJ-20261227-0001',
        ]);

        $this->post(route('admin.transactions.ship', $transaction), [
            'courier_name' => 'Gojek',
            'courier_phone' => '081234567890',
        ])
            ->assertRedirect(route('admin.login'));

        $this->assertSame(TransactionStatus::PaymentConfirmed, $transaction->fresh()->status);
        $this->assertNull($transaction->fresh()->courier_name);
    }

    public function test_admin_sees_the_courier_form_after_payment_is_confirmed(): void
    {
        $admin = Admin::factory()->create();
        $transaction = Transaction::factory()->paymentConfirmed()->create([
            'order_number' => 'SJ-20261227-0001',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.transactions.show', $transaction))
            ->assertOk()
            ->assertSee('Kirim pesanan')
            ->assertSee('Nama kurir')
            ->assertSee('Nomor HP kurir')
            ->assertSee('shadow-lg shadow-amber-400/50', false)
            ->assertSee('data-confirm-button="Ya, kirim"', false)
            ->assertSeeInOrder(['Kirim pesanan', 'Informasi pembeli']);
    }

    public function test_admin_can_ship_a_delivery_order_with_courier_details(): void
    {
        $admin = Admin::factory()->create();
        $transaction = Transaction::factory()->paymentConfirmed()->create([
            'order_number' => 'SJ-20261227-0001',
            'payment_deadline_at' => '2026-12-27 10:11:10',
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.transactions.ship', $transaction), [
                'courier_name' => 'Grab',
                'courier_phone' => '0812-3456-7890',
            ])
            ->assertRedirect(route('admin.transactions.show', $transaction))
            ->assertSessionHas('success', 'Pesanan dikirim.');

        $transaction->refresh();

        $this->assertSame(TransactionStatus::Shipped, $transaction->status);
        $this->assertSame('Grab', $transaction->courier_name);
        $this->assertSame('6281234567890', $transaction->courier_phone);
        $this->assertSame('2026-12-27 10:11:10', $transaction->payment_deadline_at?->utc()->format('Y-m-d H:i:s'));
    }

    public function test_shipping_a_delivery_order_requires_courier_name_and_phone(): void
    {
        $admin = Admin::factory()->create();
        $transaction = Transaction::factory()->paymentConfirmed()->create([
            'order_number' => 'SJ-20261227-0001',
        ]);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.transactions.show', $transaction))
            ->post(route('admin.transactions.ship', $transaction), [])
            ->assertRedirect(route('admin.transactions.show', $transaction))
            ->assertSessionHasErrors([
                'courier_name' => 'Nama kurir wajib diisi.',
                'courier_phone' => 'Nomor HP kurir wajib diisi.',
            ]);

        $this->assertSame(TransactionStatus::PaymentConfirmed, $transaction->fresh()->status);
    }

    public function test_shipping_a_delivery_order_rejects_an_invalid_courier_phone(): void
    {
        $admin = Admin::factory()->create();
        $transaction = Transaction::factory()->paymentConfirmed()->create([
            'order_number' => 'SJ-20261227-0001',
        ]);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.transactions.show', $transaction))
            ->post(route('admin.transactions.ship', $transaction), [
                'courier_name' => 'Kurir Toko',
                'courier_phone' => '0211234567',
            ])
            ->assertRedirect(route('admin.transactions.show', $transaction))
            ->assertSessionHasErrors([
                'courier_phone' => 'Nomor HP kurir harus nomor seluler Indonesia.',
            ]);

        $this->assertSame(TransactionStatus::PaymentConfirmed, $transaction->fresh()->status);
    }

    public function test_admin_can_mark_a_pickup_order_ready_without_courier_details(): void
    {
        $admin = Admin::factory()->create();
        $transaction = Transaction::factory()->paymentConfirmed()->create([
            'order_number' => 'SJ-20261227-0002',
            'fulfillment' => CartFulfillment::Pickup,
            'shipping_method' => null,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.transactions.show', $transaction))
            ->assertOk()
            ->assertSee('Tandai siap diambil')
            ->assertDontSee('Nama kurir');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.transactions.ship', $transaction))
            ->assertRedirect(route('admin.transactions.show', $transaction))
            ->assertSessionHas('success', 'Pesanan ditandai siap diambil.');

        $transaction->refresh();

        $this->assertSame(TransactionStatus::ReadyForPickup, $transaction->status);
        $this->assertNull($transaction->courier_name);
        $this->assertNull($transaction->courier_phone);
    }

    public function test_admin_cannot_ship_an_order_that_is_still_waiting_for_payment(): void
    {
        $admin = Admin::factory()->create();
        $transaction = Transaction::factory()->create([
            'order_number' => 'SJ-20261227-0003',
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.transactions.ship', $transaction), [
                'courier_name' => 'Gojek',
                'courier_phone' => '081234567890',
            ])
            ->assertRedirect(route('admin.transactions.show', $transaction))
            ->assertSessionHas('error', 'Pesanan ini belum siap dikirim.');

        $this->assertSame(TransactionStatus::PendingPayment, $transaction->fresh()->status);
    }

    public function test_admin_sees_courier_details_after_the_order_is_sent(): void
    {
        $admin = Admin::factory()->create();
        $transaction = Transaction::factory()->shipped()->create([
            'order_number' => 'SJ-20261227-0001',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.transactions.show', $transaction))
            ->assertOk()
            ->assertSee('Dikirim')
            ->assertSee('Budi Kurir')
            ->assertSee('6281234567890')
            ->assertDontSee('Kirim pesanan')
            ->assertSee('Tandai selesai')
            ->assertSee('shadow-lg shadow-amber-400/50', false)
            ->assertSeeInOrder(['Dikirim', 'Budi Kurir', '6281234567890']);
    }
}
