<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TransactionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_transaction_list_returns_401_when_the_buyer_is_not_signed_in(): void
    {
        $this->signedApi('GET', route('api.user.transactions'))
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated.');
    }

    public function test_buyer_sees_only_their_own_transactions(): void
    {
        $buyer = User::factory()->create();
        $own = Transaction::factory()->create([
            'user_id' => $buyer->id,
            'order_number' => 'SJ-20261227-0001',
            'payable_amount' => 89400,
        ]);
        Transaction::factory()->create([
            'order_number' => 'SJ-20261227-0002',
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApi('GET', route('api.user.transactions'))
            ->assertOk()
            ->assertJsonPath('message', 'Transactions retrieved.')
            ->assertJsonCount(1, 'data.transactions')
            ->assertJsonPath('data.transactions.0.id', 'SJ-20261227-0001')
            ->assertJsonPath('data.transactions.0.order_number', 'SJ-20261227-0001')
            ->assertJsonPath('data.transactions.0.status', 'pending_payment')
            ->assertJsonPath('data.transactions.0.payable_amount', 89400);
    }

    public function test_transaction_show_returns_422_when_the_id_is_missing(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->signedApi('GET', route('api.user.transactions.show'))
            ->assertUnprocessable()
            ->assertJsonPath('errors.id.0', 'The transaction is required.');
    }

    public function test_transaction_show_returns_422_when_the_id_is_invalid(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->signedApi('GET', route('api.user.transactions.show'), [
            'id' => '20000',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.id.0', 'The transaction is invalid.');
    }

    public function test_transaction_show_returns_404_when_the_transaction_belongs_to_another_buyer(): void
    {
        $transaction = Transaction::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->signedApi('GET', route('api.user.transactions.show'), [
            'id' => $transaction->order_number,
        ])
            ->assertNotFound();
    }

    public function test_buyer_can_view_their_transaction_detail(): void
    {
        $this->travelTo('2026-12-27 09:11:10');

        $buyer = User::factory()->create();
        $transaction = Transaction::factory()->create([
            'user_id' => $buyer->id,
            'order_number' => 'SJ-20261227-0001',
            'payable_amount' => 89400,
            'payment_deadline_at' => '2026-12-27 10:32:33',
        ]);
        TransactionItem::factory()->create([
            'transaction_id' => $transaction->id,
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApi('GET', route('api.user.transactions.show'), [
            'id' => $transaction->order_number,
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Transaction retrieved.')
            ->assertJsonPath('data.id', 'SJ-20261227-0001')
            ->assertJsonPath('data.order_number', 'SJ-20261227-0001')
            ->assertJsonPath('data.status', 'pending_payment')
            ->assertJsonPath('data.created_at', '2026-12-27T16:11:10+07:00')
            ->assertJsonPath('data.payment_deadline_at', '2026-12-27T17:32:33+07:00')
            ->assertJsonPath('data.payable_amount', 89400)
            ->assertJsonPath('data.items.0.name', 'BERAS PULEN 5 KG')
            ->assertJsonPath('data.bank_accounts', [])
            ->assertJsonPath('data.payment_proof_url', null)
            ->assertJsonPath('data.payment_rejection_reason', null)
            ->assertJsonPath('data.courier_name', null)
            ->assertJsonPath('data.courier_phone', null);
    }

    public function test_transaction_detail_includes_the_courier_after_the_order_is_sent(): void
    {
        $buyer = User::factory()->create();
        $transaction = Transaction::factory()->shipped()->create([
            'user_id' => $buyer->id,
            'order_number' => 'SJ-20261227-0001',
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApi('GET', route('api.user.transactions.show'), [
            'id' => $transaction->order_number,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'shipped')
            ->assertJsonPath('data.courier_name', 'Budi Kurir')
            ->assertJsonPath('data.courier_phone', '6281234567890');
    }

    public function test_transaction_detail_returns_finished_after_the_order_is_completed(): void
    {
        $buyer = User::factory()->create();
        $transaction = Transaction::factory()->finished()->create([
            'user_id' => $buyer->id,
            'order_number' => 'SJ-20261227-0001',
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApi('GET', route('api.user.transactions.show'), [
            'id' => $transaction->order_number,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'finished')
            ->assertJsonPath('data.courier_name', 'Budi Kurir');
    }
}
