<?php

namespace Tests\Feature;

use App\Enums\PaymentConfirmationDecision;
use App\Enums\TransactionStatus;
use App\Models\Admin;
use App\Models\Transaction;
use App\Models\TransactionPaymentConfirmation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTransactionPaymentConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_approve_a_payment(): void
    {
        Admin::factory()->create();
        $transaction = Transaction::factory()->pendingConfirmation()->create([
            'order_number' => 'SJ-20261227-0001',
        ]);

        $this->post(route('admin.transactions.approve', $transaction))
            ->assertRedirect(route('admin.login'));

        $this->assertSame(TransactionStatus::PendingConfirmation, $transaction->fresh()->status);
        $this->assertSame(1, TransactionPaymentConfirmation::query()->count());
        $this->assertSame(PaymentConfirmationDecision::Pending, TransactionPaymentConfirmation::query()->first()?->decision);
    }

    public function test_admin_sees_approve_and_reject_actions_for_a_waiting_confirmation(): void
    {
        Storage::fake('public');

        $admin = Admin::factory()->create();
        $transaction = Transaction::factory()->pendingConfirmation()->create([
            'order_number' => 'SJ-20261227-0001',
        ]);
        Storage::disk('public')->put('images/payment-proofs/'.$transaction->id.'/proof.webp', 'proof');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.transactions.show', $transaction))
            ->assertOk()
            ->assertSee('Setujui')
            ->assertSee('Tolak')
            ->assertSee('Lihat riwayat')
            ->assertSee('Alasan penolakan')
            ->assertSee('Bukti transfer tidak jelas')
            ->assertSee('Jumlah transfer tidak sesuai')
            ->assertSee('Lainnya')
            ->assertSee('Alasan lainnya')
            ->assertSee('Riwayat konfirmasi')
            ->assertSee('Bukti diunggah, menunggu konfirmasi')
            ->assertSee('Total belanja')
            ->assertSee('shadow-lg shadow-amber-400/50', false)
            ->assertSee('max-h-40', false)
            ->assertSee('w-40 shrink-0 flex-col', false)
            ->assertSee('data-confirm-button="Ya, setujui"', false)
            ->assertSee('data-confirm-button="Ya, tolak"', false);
    }

    public function test_admin_can_approve_a_payment_and_the_confirming_admin_is_logged(): void
    {
        Storage::fake('public');

        $admin = Admin::factory()->create([
            'name' => 'Sari Admin',
        ]);
        $transaction = Transaction::factory()->pendingConfirmation()->create([
            'order_number' => 'SJ-20261227-0001',
        ]);
        Storage::disk('public')->put('images/payment-proofs/'.$transaction->id.'/proof.webp', 'proof');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.transactions.approve', $transaction))
            ->assertRedirect(route('admin.transactions.show', $transaction))
            ->assertSessionHas('success', 'Pembayaran dikonfirmasi.');

        $this->assertSame(TransactionStatus::PaymentConfirmed, $transaction->fresh()->status);
        $this->assertDatabaseHas('transaction_payment_confirmations', [
            'transaction_id' => $transaction->id,
            'admin_id' => $admin->id,
            'admin_name' => 'Sari Admin',
            'decision' => PaymentConfirmationDecision::Approved->value,
            'reason' => null,
            'payment_proof_path' => 'images/payment-proofs/'.$transaction->id.'/proof.webp',
        ]);
        $this->assertSame(1, TransactionPaymentConfirmation::query()->count());

        $this->actingAs($admin, 'admin')
            ->get(route('admin.transactions.show', $transaction))
            ->assertOk()
            ->assertSee('Pembayaran dikonfirmasi')
            ->assertSee('bg-emerald-100', false)
            ->assertSee('Disetujui oleh Sari Admin')
            ->assertSee('Lihat riwayat')
            ->assertDontSee('Setujui')
            ->assertSee('Kirim pesanan');
    }

    public function test_rejecting_a_payment_returns_an_error_when_the_reason_is_missing(): void
    {
        Storage::fake('public');

        $admin = Admin::factory()->create();
        $transaction = Transaction::factory()->pendingConfirmation()->create([
            'order_number' => 'SJ-20261227-0001',
        ]);
        Storage::disk('public')->put('images/payment-proofs/'.$transaction->id.'/proof.webp', 'proof');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.transactions.show', $transaction))
            ->post(route('admin.transactions.reject', $transaction))
            ->assertRedirect(route('admin.transactions.show', $transaction))
            ->assertSessionHasErrors(['reason_code' => 'Alasan penolakan wajib dipilih.']);

        $this->assertSame(TransactionStatus::PendingConfirmation, $transaction->fresh()->status);
        $this->assertSame(1, TransactionPaymentConfirmation::query()->count());
        $this->assertSame(PaymentConfirmationDecision::Pending, TransactionPaymentConfirmation::query()->first()?->decision);
    }

    public function test_rejecting_a_payment_returns_an_error_when_lainnya_has_no_reason(): void
    {
        Storage::fake('public');

        $admin = Admin::factory()->create();
        $transaction = Transaction::factory()->pendingConfirmation()->create([
            'order_number' => 'SJ-20261227-0001',
        ]);
        Storage::disk('public')->put('images/payment-proofs/'.$transaction->id.'/proof.webp', 'proof');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.transactions.show', $transaction))
            ->post(route('admin.transactions.reject', $transaction), [
                'reason_code' => 'other',
            ])
            ->assertRedirect(route('admin.transactions.show', $transaction))
            ->assertSessionHasErrors(['reason' => 'Alasan penolakan wajib diisi.']);

        $this->assertSame(TransactionStatus::PendingConfirmation, $transaction->fresh()->status);
        $this->assertSame(PaymentConfirmationDecision::Pending, TransactionPaymentConfirmation::query()->first()?->decision);
    }

    public function test_admin_can_reject_a_payment_with_a_custom_lainnya_reason(): void
    {
        Storage::fake('public');

        $admin = Admin::factory()->create([
            'name' => 'Budi Admin',
        ]);
        $transaction = Transaction::factory()->pendingConfirmation()->create([
            'order_number' => 'SJ-20261227-0001',
        ]);
        Storage::disk('public')->put('images/payment-proofs/'.$transaction->id.'/proof.webp', 'proof');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.transactions.reject', $transaction), [
                'reason_code' => 'other',
                'reason' => 'Rekening tujuan salah.',
            ])
            ->assertRedirect(route('admin.transactions.show', $transaction))
            ->assertSessionHas('success', 'Pembayaran ditolak. Pembeli dapat mengunggah bukti baru.');

        $this->assertSame(TransactionStatus::PaymentRejected, $transaction->fresh()->status);
        $this->assertDatabaseHas('transaction_payment_confirmations', [
            'transaction_id' => $transaction->id,
            'decision' => PaymentConfirmationDecision::Rejected->value,
            'reason' => 'Rekening tujuan salah.',
        ]);
    }

    public function test_admin_can_reject_a_payment_and_the_confirming_admin_is_logged(): void
    {
        Storage::fake('public');

        $admin = Admin::factory()->create([
            'name' => 'Budi Admin',
        ]);
        $transaction = Transaction::factory()->pendingConfirmation()->create([
            'order_number' => 'SJ-20261227-0001',
        ]);
        Storage::disk('public')->put('images/payment-proofs/'.$transaction->id.'/proof.webp', 'proof');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.transactions.reject', $transaction), [
                'reason_code' => 'amount_mismatch',
            ])
            ->assertRedirect(route('admin.transactions.show', $transaction))
            ->assertSessionHas('success', 'Pembayaran ditolak. Pembeli dapat mengunggah bukti baru.');

        $this->assertSame(TransactionStatus::PaymentRejected, $transaction->fresh()->status);
        $this->assertDatabaseHas('transaction_payment_confirmations', [
            'transaction_id' => $transaction->id,
            'admin_id' => $admin->id,
            'admin_name' => 'Budi Admin',
            'decision' => PaymentConfirmationDecision::Rejected->value,
            'reason' => 'Jumlah transfer tidak sesuai',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.transactions.show', $transaction))
            ->assertOk()
            ->assertSee('Ditolak')
            ->assertSee('bg-red-50', false)
            ->assertSee('Bukti pembayaran ditolak')
            ->assertSee('Alasan penolakan: Jumlah transfer tidak sesuai')
            ->assertSee('Ditolak oleh Budi Admin')
            ->assertSee('Lihat riwayat')
            ->assertDontSee('Setujui');
    }

    public function test_admin_cannot_approve_a_payment_that_is_not_waiting_for_confirmation(): void
    {
        $admin = Admin::factory()->create();
        $transaction = Transaction::factory()->create([
            'order_number' => 'SJ-20261227-0001',
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.transactions.approve', $transaction))
            ->assertRedirect(route('admin.transactions.show', $transaction))
            ->assertSessionHas('error', 'Pesanan ini tidak menunggu konfirmasi pembayaran.');

        $this->assertSame(TransactionStatus::PendingPayment, $transaction->fresh()->status);
        $this->assertSame(0, TransactionPaymentConfirmation::query()->count());
    }

    public function test_admin_cannot_confirm_the_same_payment_twice(): void
    {
        Storage::fake('public');

        $admin = Admin::factory()->create([
            'name' => 'Sari Admin',
        ]);
        $transaction = Transaction::factory()->pendingConfirmation()->create([
            'order_number' => 'SJ-20261227-0001',
        ]);
        Storage::disk('public')->put('images/payment-proofs/'.$transaction->id.'/proof.webp', 'proof');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.transactions.approve', $transaction))
            ->assertRedirect(route('admin.transactions.show', $transaction));

        $this->actingAs($admin, 'admin')
            ->post(route('admin.transactions.reject', $transaction), [
                'reason_code' => 'unclear_proof',
            ])
            ->assertRedirect(route('admin.transactions.show', $transaction))
            ->assertSessionHas('error', 'Pesanan ini tidak menunggu konfirmasi pembayaran.');

        $this->assertSame(TransactionStatus::PaymentConfirmed, $transaction->fresh()->status);
        $this->assertSame(1, TransactionPaymentConfirmation::query()->count());
    }

    public function test_reject_reason_is_escaped_on_the_transaction_detail(): void
    {
        Storage::fake('public');

        $admin = Admin::factory()->create();
        $transaction = Transaction::factory()->create([
            'order_number' => 'SJ-20261227-0001',
            'status' => TransactionStatus::PaymentRejected,
        ]);
        TransactionPaymentConfirmation::factory()->rejected('<script>alert(1)</script>')->create([
            'transaction_id' => $transaction->id,
            'admin_id' => $admin->id,
            'admin_name' => $admin->name,
            'payment_proof_path' => 'images/payment-proofs/'.$transaction->id.'/proof.webp',
        ]);
        Storage::disk('public')->put('images/payment-proofs/'.$transaction->id.'/proof.webp', 'proof');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.transactions.show', $transaction))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }
}
