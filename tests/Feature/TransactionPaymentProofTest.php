<?php

namespace Tests\Feature;

use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TransactionPaymentProofTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_proof_upload_returns_401_when_the_buyer_is_not_signed_in(): void
    {
        $this->signedApiUpload(route('api.user.transactions.payment-proof'), [
            'id' => 'SJ-20261227-0001',
        ], [
            'image' => UploadedFile::fake()->image('proof.jpg', 800, 600),
        ])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated.');
    }

    public function test_payment_proof_upload_returns_422_when_the_id_is_missing(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->signedApiUpload(route('api.user.transactions.payment-proof'), [], [
            'image' => UploadedFile::fake()->image('proof.jpg', 800, 600),
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.id.0', 'The transaction is required.');
    }

    public function test_payment_proof_upload_returns_422_when_the_image_is_missing(): void
    {
        $buyer = User::factory()->create();
        $transaction = Transaction::factory()->create([
            'user_id' => $buyer->id,
            'order_number' => 'SJ-20261227-0001',
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApiUpload(route('api.user.transactions.payment-proof'), [
            'id' => $transaction->order_number,
        ], [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.image.0', 'The payment proof is required.');
    }

    public function test_payment_proof_upload_returns_404_when_the_transaction_belongs_to_another_buyer(): void
    {
        $transaction = Transaction::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->signedApiUpload(route('api.user.transactions.payment-proof'), [
            'id' => $transaction->order_number,
        ], [
            'image' => UploadedFile::fake()->image('proof.jpg', 800, 600),
        ])
            ->assertNotFound();
    }

    public function test_buyer_can_upload_a_payment_proof_and_the_order_waits_for_confirmation(): void
    {
        Storage::fake('public');
        $buyer = User::factory()->create();
        $transaction = Transaction::factory()->create([
            'user_id' => $buyer->id,
            'order_number' => 'SJ-20261227-0001',
            'payable_amount' => 89400,
        ]);
        Sanctum::actingAs($buyer);

        $response = $this->signedApiUpload(route('api.user.transactions.payment-proof'), [
            'id' => $transaction->order_number,
        ], [
            'image' => UploadedFile::fake()->image('proof.jpg', 2000, 1200),
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Payment proof uploaded.')
            ->assertJsonPath('data.id', 'SJ-20261227-0001')
            ->assertJsonPath('data.status', 'pending_confirmation');

        $transaction->refresh();
        $confirmation = $transaction->paymentConfirmations()->first();
        $this->assertSame(TransactionStatus::PendingConfirmation, $transaction->status);
        $this->assertNotNull($confirmation);
        $this->assertSame('public', $confirmation->payment_proof_disk);
        $this->assertSame('pending', $confirmation->decision->value);
        Storage::disk('public')->assertExists($confirmation->payment_proof_path);
        $this->assertSame(
            Storage::disk('public')->url($confirmation->payment_proof_path),
            $response->json('data.payment_proof_url'),
        );
        $this->assertStringEndsWith('.webp', $confirmation->payment_proof_path);
    }

    public function test_buyer_can_replace_a_payment_proof_while_waiting_for_confirmation(): void
    {
        Storage::fake('public');
        $buyer = User::factory()->create();
        $transaction = Transaction::factory()->create([
            'user_id' => $buyer->id,
            'order_number' => 'SJ-20261227-0001',
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApiUpload(route('api.user.transactions.payment-proof'), [
            'id' => $transaction->order_number,
        ], [
            'image' => UploadedFile::fake()->image('proof.jpg', 800, 600),
        ])->assertOk();

        $firstPath = $transaction->paymentConfirmations()->first()?->payment_proof_path;

        $this->signedApiUpload(route('api.user.transactions.payment-proof'), [
            'id' => $transaction->order_number,
        ], [
            'image' => UploadedFile::fake()->image('replacement.png', 900, 700),
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'pending_confirmation');

        $replacedPath = $transaction->paymentConfirmations()->first()?->payment_proof_path;
        Storage::disk('public')->assertMissing($firstPath);
        $this->assertNotSame($firstPath, $replacedPath);
        Storage::disk('public')->assertExists($replacedPath);
        $this->assertSame(1, $transaction->paymentConfirmations()->count());
    }

    public function test_payment_proof_upload_returns_422_when_the_deadline_has_passed(): void
    {
        $this->travelTo('2026-12-27 04:00:00');

        $buyer = User::factory()->create();
        $transaction = Transaction::factory()->create([
            'user_id' => $buyer->id,
            'order_number' => 'SJ-20261227-0001',
            'payment_deadline_at' => '2026-12-27 03:00:00',
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApiUpload(route('api.user.transactions.payment-proof'), [
            'id' => $transaction->order_number,
        ], [
            'image' => UploadedFile::fake()->image('proof.jpg', 800, 600),
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.id.0', 'The payment deadline has passed.');

        $this->assertSame(TransactionStatus::PendingPayment, $transaction->fresh()->status);
        $this->assertSame(0, $transaction->paymentConfirmations()->count());
    }

    public function test_buyer_can_reupload_a_payment_proof_after_admin_rejection(): void
    {
        $this->travelTo('2026-12-27 04:00:00');
        Storage::fake('public');

        $buyer = User::factory()->create();
        $transaction = Transaction::factory()->paymentRejected()->create([
            'user_id' => $buyer->id,
            'order_number' => 'SJ-20261227-0001',
            'payment_deadline_at' => '2026-12-27 03:00:00',
        ]);
        Storage::disk('public')->put('images/payment-proofs/'.$transaction->id.'/proof.webp', 'proof');
        Sanctum::actingAs($buyer);

        $this->signedApi('GET', route('api.user.transactions.show'), [
            'id' => $transaction->order_number,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'payment_rejected')
            ->assertJsonPath('data.payment_rejection_reason', 'Nominal transfer tidak sesuai.');

        $this->signedApiUpload(route('api.user.transactions.payment-proof'), [
            'id' => $transaction->order_number,
        ], [
            'image' => UploadedFile::fake()->image('replacement.jpg', 800, 600),
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Payment proof uploaded.')
            ->assertJsonPath('data.status', 'pending_confirmation')
            ->assertJsonPath('data.payment_rejection_reason', null);

        $this->assertSame(TransactionStatus::PendingConfirmation, $transaction->fresh()->status);
        $this->assertSame(2, $transaction->paymentConfirmations()->count());
        Storage::disk('public')->assertExists($transaction->paymentConfirmations()->first()?->payment_proof_path);
    }

    public function test_payment_proof_upload_returns_422_when_the_payment_is_already_confirmed(): void
    {
        Storage::fake('public');
        $buyer = User::factory()->create();
        $transaction = Transaction::factory()->paymentConfirmed()->create([
            'user_id' => $buyer->id,
            'order_number' => 'SJ-20261227-0001',
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApiUpload(route('api.user.transactions.payment-proof'), [
            'id' => $transaction->order_number,
        ], [
            'image' => UploadedFile::fake()->image('proof.jpg', 800, 600),
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.id.0', 'This transaction cannot accept a payment proof.');

        $this->assertSame(TransactionStatus::PaymentConfirmed, $transaction->fresh()->status);
    }
}
