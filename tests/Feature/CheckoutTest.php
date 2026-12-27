<?php

namespace Tests\Feature;

use App\Enums\TransactionStatus;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\GfProduct;
use App\Models\GfProductDetail;
use App\Models\GfProductSalePrice;
use App\Models\GfProductUnit;
use App\Models\ShippingRate;
use App\Models\ShippingSetting;
use App\Models\StoreBankAccount;
use App\Models\StoreSetting;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_returns_401_when_the_buyer_is_not_signed_in(): void
    {
        $this->signedApi('POST', route('api.user.cart.checkout'))
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated.');
    }

    public function test_checkout_returns_422_when_the_cart_id_is_missing(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->signedApi('POST', route('api.user.cart.checkout'))
            ->assertUnprocessable()
            ->assertJsonPath('errors.id.0', 'The cart is required.');
    }

    public function test_checkout_returns_422_when_the_cart_id_is_invalid(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->signedApi('POST', route('api.user.cart.checkout'), [
            'id' => 'not-a-cart',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.id.0', 'The cart is invalid.');
    }

    public function test_checkout_returns_404_when_the_cart_belongs_to_another_buyer(): void
    {
        $cart = Cart::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->signedApi('POST', route('api.user.cart.checkout'), [
            'id' => $cart->id,
        ])
            ->assertNotFound();
    }

    public function test_checkout_returns_422_when_the_cart_is_empty(): void
    {
        $buyer = User::factory()->create();
        Cart::factory()->create([
            'user_id' => $buyer->id,
        ]);
        StoreBankAccount::factory()->create();
        Sanctum::actingAs($buyer);

        $this->checkout($buyer)
            ->assertUnprocessable()
            ->assertJsonPath('errors.cart.0', 'The cart is empty.');
    }

    public function test_checkout_returns_422_when_shipping_is_not_ready(): void
    {
        $buyer = User::factory()->create();
        $this->cartWithProduct($buyer, $this->product(stock: 10), quantity: 1);
        $this->storeWithRates();
        StoreBankAccount::factory()->create();
        Address::factory()->preferred()->create([
            'user_id' => $buyer->id,
        ]);
        Sanctum::actingAs($buyer);

        $this->checkout($buyer)
            ->assertUnprocessable()
            ->assertJsonPath('errors.fulfillment.0', 'Shipping is not available for this cart.');
    }

    public function test_checkout_returns_422_when_the_store_has_no_bank_account(): void
    {
        $buyer = $this->readyBuyer();
        Sanctum::actingAs($buyer);

        $this->checkout($buyer)
            ->assertUnprocessable()
            ->assertJsonPath('errors.bank_accounts.0', 'The store bank account is not configured.');
    }

    public function test_checkout_creates_a_pending_payment_transaction_for_priority_delivery(): void
    {
        $this->travelTo('2026-12-26 03:00:00');
        $buyer = $this->readyBuyer();
        StoreBankAccount::factory()->create([
            'bank_name' => 'BCA',
            'account_number' => '1234567890',
            'account_name' => 'Serba Jaya',
        ]);
        Sanctum::actingAs($buyer);

        $response = $this->checkout($buyer)
            ->assertOk()
            ->assertJsonPath('message', 'Checkout created.')
            ->assertJsonPath('data.id', 'SJ-20261226-0001')
            ->assertJsonPath('data.created_at', '2026-12-26T10:00:00+07:00')
            ->assertJsonPath('data.payable_amount', 89400)
            ->assertJsonPath('data.payment_deadline_at', '2026-12-26T11:00:00+07:00')
            ->assertJsonPath('data.bank_accounts.0.bank_name', 'BCA')
            ->assertJsonPath('data.bank_accounts.0.account_number', '1234567890')
            ->assertJsonPath('data.bank_accounts.0.account_name', 'Serba Jaya')
            ->assertExactJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'created_at',
                    'payable_amount',
                    'payment_deadline_at',
                    'bank_accounts' => [
                        '*' => [
                            'id',
                            'bank_name',
                            'account_number',
                            'account_name',
                            'logo_url',
                        ],
                    ],
                ],
                'errors',
            ]);

        $this->assertSame(
            ['id', 'created_at', 'payable_amount', 'payment_deadline_at', 'bank_accounts'],
            array_keys($response->json('data')),
        );

        $this->assertDatabaseHas('transactions', [
            'id' => 20000,
            'user_id' => $buyer->id,
            'order_number' => 'SJ-20261226-0001',
            'status' => TransactionStatus::PendingPayment->value,
            'payable_amount' => 89400,
            'shipping_cost' => 15000,
            'shipping_address' => 'Jl. Melati No. 12, 78121',
            'payment_deadline_at' => '2026-12-26 04:00:00',
        ]);
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertDatabaseHas('carts', [
            'user_id' => $buyer->id,
            'fulfillment' => null,
            'shipping_method' => null,
        ]);
    }

    public function test_checkout_uses_the_slot_start_when_it_is_sooner_than_one_hour(): void
    {
        $this->travelTo('2026-12-26 02:20:00');
        $buyer = User::factory()->create();
        $this->storeWithRates();
        ShippingSetting::factory()->create();
        StoreBankAccount::factory()->create();
        Address::factory()->preferred()->create([
            'user_id' => $buyer->id,
        ]);
        $cart = $this->cartWithProduct($buyer, $this->product(stock: 10), quantity: 1);
        $cart->update([
            'fulfillment' => 'delivery',
            'shipping_method' => 'scheduled',
            'scheduled_on' => '2026-12-26',
            'shipping_slot_starts_at' => '10:00:00',
        ]);
        Sanctum::actingAs($buyer);

        $this->checkout($buyer)
            ->assertOk()
            ->assertJsonPath('data.payable_amount', 84400)
            ->assertJsonPath('data.payment_deadline_at', '2026-12-26T10:00:00+07:00');

        $this->assertDatabaseHas('transactions', [
            'user_id' => $buyer->id,
            'shipping_method' => 'scheduled',
            'scheduled_on' => '2026-12-26',
            'payable_amount' => 84400,
        ]);
    }

    public function test_checkout_keeps_the_one_hour_limit_when_the_slot_is_later(): void
    {
        $this->travelTo('2026-12-26 03:00:00');
        $buyer = User::factory()->create();
        $this->storeWithRates();
        ShippingSetting::factory()->create();
        StoreBankAccount::factory()->create();
        Address::factory()->preferred()->create([
            'user_id' => $buyer->id,
        ]);
        $cart = $this->cartWithProduct($buyer, $this->product(stock: 10), quantity: 1);
        $cart->update([
            'fulfillment' => 'delivery',
            'shipping_method' => 'scheduled',
            'scheduled_on' => '2026-12-27',
            'shipping_slot_starts_at' => '10:00:00',
        ]);
        Sanctum::actingAs($buyer);

        $this->checkout($buyer)
            ->assertOk()
            ->assertJsonPath('data.payment_deadline_at', '2026-12-26T11:00:00+07:00');
    }

    public function test_checkout_keeps_the_quoted_ongkir_after_the_buyer_moves_the_address_farther_away(): void
    {
        $this->travelTo('2026-12-26 03:00:00');
        $buyer = $this->readyBuyer();
        StoreBankAccount::factory()->create();
        Sanctum::actingAs($buyer);

        $this->checkout($buyer)
            ->assertOk()
            ->assertJsonPath('data.id', 'SJ-20261226-0001')
            ->assertJsonPath('data.payable_amount', 89400);

        Address::query()->where('user_id', $buyer->id)->update([
            'address_line' => 'Jl. Jauh No. 99',
            'latitude' => -0.5263300,
            'longitude' => 109.8425000,
        ]);

        $this->signedApi('GET', route('api.user.transactions.show'), [
            'id' => 'SJ-20261226-0001',
        ])
            ->assertOk()
            ->assertJsonPath('data.shipping_cost', 15000)
            ->assertJsonPath('data.payable_amount', 89400)
            ->assertJsonPath('data.address.full_address', 'Jl. Melati No. 12, 78121');

        $this->assertDatabaseHas('transactions', [
            'order_number' => 'SJ-20261226-0001',
            'shipping_cost' => 15000,
            'shipping_address' => 'Jl. Melati No. 12, 78121',
        ]);
    }

    public function test_checkout_increments_the_voucher_used_count_when_the_voucher_is_still_usable(): void
    {
        $this->travelTo('2026-12-26 03:00:00');
        $buyer = $this->readyBuyer();
        StoreBankAccount::factory()->create();
        $voucher = Voucher::factory()->create([
            'code' => 'SJNEWYEAR10K',
            'value' => 10000,
            'min_purchase' => null,
            'usage_limit' => 5,
            'used_count' => 0,
        ]);
        Cart::query()->where('user_id', $buyer->id)->update([
            'coupon_code' => $voucher->code,
        ]);
        Sanctum::actingAs($buyer);

        $this->checkout($buyer)
            ->assertOk()
            ->assertJsonPath('data.payable_amount', 79400);

        $this->assertSame(1, $voucher->fresh()->used_count);
        $this->assertDatabaseHas('transactions', [
            'user_id' => $buyer->id,
            'coupon_code' => 'SJNEWYEAR10K',
            'discount_amount' => 10000,
            'payable_amount' => 79400,
        ]);
    }

    public function test_checkout_returns_422_when_the_applied_voucher_expires_before_checkout(): void
    {
        $this->travelTo('2026-12-26 16:59:59');
        $buyer = $this->readyBuyer();
        StoreBankAccount::factory()->create();
        $voucher = Voucher::factory()->create([
            'code' => 'SJLASTDAY10K',
            'value' => 10000,
            'min_purchase' => null,
            'starts_on' => '2026-12-01',
            'ends_on' => '2026-12-26',
            'used_count' => 0,
        ]);
        Cart::query()->where('user_id', $buyer->id)->update([
            'coupon_code' => $voucher->code,
        ]);
        Sanctum::actingAs($buyer);

        $this->travelTo('2026-12-26 17:00:01');

        $this->checkout($buyer)
            ->assertUnprocessable()
            ->assertJsonPath('message', 'The voucher can no longer be used. Remove it before checkout.')
            ->assertJsonPath('errors.coupon_code.0', 'The voucher can no longer be used. Remove it before checkout.');

        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseHas('carts', [
            'user_id' => $buyer->id,
            'coupon_code' => 'SJLASTDAY10K',
        ]);
        $this->assertDatabaseCount('cart_items', 1);
        $this->assertSame(0, $voucher->fresh()->used_count);
    }

    public function test_checkout_returns_422_when_another_buyer_already_used_the_last_voucher_quota(): void
    {
        $this->travelTo('2026-12-26 03:00:00');
        $voucher = Voucher::factory()->create([
            'code' => 'SJLASTUSE10K',
            'value' => 10000,
            'min_purchase' => null,
            'usage_limit' => 1,
            'used_count' => 0,
        ]);
        StoreBankAccount::factory()->create();
        $this->storeWithRates();
        $product = $this->product(stock: 10);

        $firstBuyer = User::factory()->create();
        Address::factory()->preferred()->create([
            'user_id' => $firstBuyer->id,
        ]);
        $this->cartWithProduct($firstBuyer, $product, quantity: 1)->update([
            'fulfillment' => 'delivery',
            'shipping_method' => 'priority',
            'coupon_code' => $voucher->code,
        ]);
        Sanctum::actingAs($firstBuyer);
        $this->checkout($firstBuyer)->assertOk();

        $secondBuyer = User::factory()->create();
        Address::factory()->preferred()->create([
            'user_id' => $secondBuyer->id,
        ]);
        $this->cartWithProduct($secondBuyer, $product, quantity: 1)->update([
            'fulfillment' => 'delivery',
            'shipping_method' => 'priority',
            'coupon_code' => $voucher->code,
        ]);
        Sanctum::actingAs($secondBuyer);

        $this->checkout($secondBuyer)
            ->assertUnprocessable()
            ->assertJsonPath('errors.coupon_code.0', 'The voucher can no longer be used. Remove it before checkout.');

        $this->assertSame(1, $voucher->fresh()->used_count);
        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseHas('carts', [
            'user_id' => $secondBuyer->id,
            'coupon_code' => 'SJLASTUSE10K',
        ]);
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => Cart::query()->where('user_id', $secondBuyer->id)->value('id'),
        ]);
    }

    public function test_checkout_returns_422_when_the_applied_voucher_no_longer_meets_the_cart(): void
    {
        $this->travelTo('2026-12-26 03:00:00');
        $buyer = $this->readyBuyer();
        StoreBankAccount::factory()->create();
        $voucher = Voucher::factory()->create([
            'code' => 'SJMIN100K',
            'value' => 10000,
            'min_purchase' => 100000,
            'used_count' => 0,
        ]);
        Cart::query()->where('user_id', $buyer->id)->update([
            'coupon_code' => $voucher->code,
        ]);
        Sanctum::actingAs($buyer);

        $this->checkout($buyer)
            ->assertUnprocessable()
            ->assertJsonPath('errors.coupon_code.0', 'The voucher can no longer be used. Remove it before checkout.');

        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame(0, $voucher->fresh()->used_count);
        $this->assertDatabaseHas('carts', [
            'user_id' => $buyer->id,
            'coupon_code' => 'SJMIN100K',
        ]);
    }

    public function test_a_pending_transaction_still_occupies_its_delivery_slot(): void
    {
        $this->travelTo('2026-12-26 03:00:00');
        ShippingSetting::factory()->create(['slot_capacity' => 1]);
        Transaction::factory()->create([
            'shipping_method' => 'scheduled',
            'scheduled_on' => '2026-12-27',
            'shipping_slot_starts_at' => '10:00:00',
        ]);
        Sanctum::actingAs(User::factory()->create());

        $this->signedApi('GET', route('api.user.cart.shipping.slots'))
            ->assertOk()
            ->assertJsonPath('data.days.1.slots.2.starts_at', '10:00')
            ->assertJsonPath('data.days.1.slots.2.booked', 1)
            ->assertJsonPath('data.days.1.slots.2.available', false);
    }

    private function checkout(User $buyer): TestResponse
    {
        return $this->signedApi('POST', route('api.user.cart.checkout'), [
            'id' => Cart::query()->where('user_id', $buyer->id)->value('id'),
        ]);
    }

    private function readyBuyer(): User
    {
        $buyer = User::factory()->create();
        $this->storeWithRates();
        Address::factory()->preferred()->create([
            'user_id' => $buyer->id,
        ]);
        $cart = $this->cartWithProduct($buyer, $this->product(stock: 10), quantity: 1);
        $cart->update([
            'fulfillment' => 'delivery',
            'shipping_method' => 'priority',
        ]);

        return $buyer;
    }

    private function storeWithRates(): void
    {
        StoreSetting::factory()->create();
        ShippingRate::factory()->create();
    }

    private function cartWithProduct(User $buyer, GfProduct $product, int $quantity): Cart
    {
        $cart = Cart::factory()->create([
            'user_id' => $buyer->id,
        ]);
        CartItem::factory()->create([
            'cart_id' => $cart->id,
            'gf_product_id' => $product->id,
            'unit' => 'PCS',
            'quantity' => $quantity,
        ]);

        return $cart;
    }

    private function product(int $stock): GfProduct
    {
        $product = GfProduct::factory()->create([
            'code' => 'SMB0001',
            'name' => 'BERAS PULEN 5 KG',
            'status' => 'Aktif',
            'base_unit' => 'PCS',
            'stock' => $stock,
        ]);

        GfProductUnit::factory()->create([
            'gf_product_id' => $product->id,
            'position' => 1,
            'name' => 'PCS',
            'conversion' => 1,
        ]);
        GfProductSalePrice::factory()->create([
            'gf_product_id' => $product->id,
            'level' => 1,
            'unit' => 'PCS',
            'amount' => 74400,
        ]);
        GfProductDetail::factory()->create([
            'gf_product_id' => $product->id,
            'image_disk' => null,
            'image_path' => null,
        ]);

        return $product;
    }
}
