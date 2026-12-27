<?php

namespace Tests\Feature;

use App\Enums\CartFulfillment;
use App\Models\Admin;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminTransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_view_transactions(): void
    {
        Admin::factory()->create();

        $this->get(route('admin.transactions.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_view_the_transaction_list(): void
    {
        $admin = Admin::factory()->create();
        $buyer = User::factory()->create([
            'name' => 'Nadia Putri',
        ]);
        Transaction::factory()->create([
            'user_id' => $buyer->id,
            'order_number' => 'SJ-20261227-0001',
            'payable_amount' => 89400,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.transactions.index'))
            ->assertOk()
            ->assertSee('SJ-20261227-0001')
            ->assertSee('Nadia Putri')
            ->assertSee('Pembayaran')
            ->assertSee('Pengiriman')
            ->assertSee('Menunggu pembayaran')
            ->assertSee('Belum diproses')
            ->assertSee('bg-amber-50', false)
            ->assertSee('bg-slate-100', false)
            ->assertSee('Rp 89.400')
            ->assertSee('Lihat detail')
            ->assertSee(route('admin.transactions.show', 'SJ-20261227-0001'), false);
    }

    public function test_admin_can_view_transaction_details(): void
    {
        $admin = Admin::factory()->create();
        $transaction = Transaction::factory()->create([
            'order_number' => 'SJ-20261227-0001',
            'payable_amount' => 89400,
        ]);
        TransactionItem::factory()->create([
            'transaction_id' => $transaction->id,
            'name' => 'BERAS PULEN 5 KG',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.transactions.show', $transaction))
            ->assertOk()
            ->assertSee('SJ-20261227-0001')
            ->assertSee('Alur pesanan')
            ->assertSee('Menunggu pembayaran pembeli')
            ->assertSee('Menunggu konfirmasi admin')
            ->assertSee('Pembayaran dikonfirmasi')
            ->assertDontSee('Pesanan diproses')
            ->assertSee('Pesanan dikirim')
            ->assertSee('Pesanan selesai')
            ->assertSee('Sedang berjalan')
            ->assertSee('Belum')
            ->assertSee('Informasi pembeli')
            ->assertSee('Pembayaran')
            ->assertSee('Pengiriman')
            ->assertSee('Menunggu pembayaran')
            ->assertSee('Belum diproses')
            ->assertSee('bg-amber-50', false)
            ->assertSee('bg-slate-100', false)
            ->assertSee('Total belanja')
            ->assertSee('Bukti pembayaran')
            ->assertSee('Belum ada bukti pembayaran.')
            ->assertDontSee('shadow-lg shadow-amber-400/50', false)
            ->assertSee('Kode')
            ->assertSee('SMB0001')
            ->assertSee('BERAS PULEN 5 KG')
            ->assertSee('Rp 89.400')
            ->assertDontSee('[&_dd]:font-semibold', false)
            ->assertDontSee('<strong>BERAS PULEN 5 KG</strong>', false)
            ->assertSee('Kembali ke transaksi')
            ->assertSee('lg:grid-cols-2', false)
            ->assertDontSee('Batas bayar pesanan ini sudah lewat.')
            ->assertDontSee('Kirim pesanan');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.transactions.show', (string) $transaction->id))
            ->assertNotFound();
    }

    public function test_admin_sees_pickup_ready_step_on_a_pickup_order(): void
    {
        $admin = Admin::factory()->create();
        $transaction = Transaction::factory()->create([
            'order_number' => 'SJ-20261227-0002',
            'fulfillment' => CartFulfillment::Pickup,
            'shipping_method' => null,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.transactions.show', $transaction))
            ->assertOk()
            ->assertSee('Siap diambil')
            ->assertDontSee('Pesanan dikirim');
    }

    public function test_admin_sees_that_the_payment_deadline_has_passed(): void
    {
        $this->travelTo('2026-12-27 04:00:00');

        $admin = Admin::factory()->create();
        $transaction = Transaction::factory()->create([
            'order_number' => 'SJ-20261227-0003',
            'payment_deadline_at' => '2026-12-27 03:00:00',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.transactions.show', $transaction))
            ->assertOk()
            ->assertSee('Menunggu pembayaran pembeli')
            ->assertSee('Sedang berjalan')
            ->assertSee('Batas bayar pesanan ini sudah lewat.');
    }

    public function test_admin_sees_the_payment_deadline_in_jakarta_time(): void
    {
        $this->travelTo('2026-12-27 09:11:10');

        $admin = Admin::factory()->create();
        $transaction = Transaction::factory()->create([
            'order_number' => 'SJ-20261227-0005',
            'payment_deadline_at' => '2026-12-27 10:32:33',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.transactions.show', $transaction))
            ->assertOk()
            ->assertSee('27 Des 2026, 16.11')
            ->assertSee('27 Des 2026, 17.32')
            ->assertDontSee('28 Des 2026, 00.32');
    }

    public function test_admin_and_buyer_see_the_same_jakarta_payment_deadline(): void
    {
        $this->travelTo('2026-12-27 09:11:10');

        $admin = Admin::factory()->create();
        $buyer = User::factory()->create();
        $transaction = Transaction::factory()->create([
            'user_id' => $buyer->id,
            'order_number' => 'SJ-20261227-0006',
            'payment_deadline_at' => '2026-12-27 10:32:33',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.transactions.show', $transaction))
            ->assertOk()
            ->assertSee('27 Des 2026, 17.32');

        Sanctum::actingAs($buyer);

        $this->signedApi('GET', route('api.user.transactions.show'), [
            'id' => $transaction->order_number,
        ])
            ->assertOk()
            ->assertJsonPath('data.payment_deadline_at', '2026-12-27T17:32:33+07:00');
    }

    public function test_admin_sees_the_uploaded_payment_proof(): void
    {
        Storage::fake('public');
        $admin = Admin::factory()->create();
        $transaction = Transaction::factory()->pendingConfirmation()->create([
            'order_number' => 'SJ-20261227-0004',
        ]);
        Storage::disk('public')->put('images/payment-proofs/'.$transaction->id.'/proof.webp', 'proof');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.transactions.show', $transaction))
            ->assertOk()
            ->assertSee('Menunggu konfirmasi')
            ->assertSee('bg-sky-50', false)
            ->assertSee(Storage::disk('public')->url('images/payment-proofs/'.$transaction->id.'/proof.webp'), false)
            ->assertDontSee('Belum ada bukti pembayaran.')
            ->assertSee('Total belanja')
            ->assertSee('shadow-lg shadow-amber-400/50', false)
            ->assertSeeInOrder(['Total belanja', 'Bukti pembayaran'])
            ->assertSee('max-h-40', false)
            ->assertDontSee('max-h-80', false)
            ->assertSee('w-40 shrink-0 flex-col', false)
            ->assertSee('Setujui')
            ->assertSee('Tolak')
            ->assertSee('Lihat riwayat');
    }
}
