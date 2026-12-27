<?php

namespace Tests\Feature;

use App\Enums\CartFulfillment;
use App\Enums\ShippingMethod;
use App\Enums\VoucherApplyTo;
use App\Enums\VoucherValueType;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\GfProduct;
use App\Models\GfProductDetail;
use App\Models\GfProductSalePrice;
use App\Models\GfProductUnit;
use App\Models\ShippingRate;
use App\Models\ShippingSetting;
use App\Models\StoreSetting;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CartShippingTest extends TestCase
{
    use RefreshDatabase;

    public function test_shipping_returns_401_when_the_buyer_is_not_signed_in(): void
    {
        $this->signedApi('POST', route('api.user.cart.shipping'), [
            'fulfillment' => 'pickup',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated.');
    }

    public function test_shipping_returns_422_when_fulfillment_is_missing(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->signedApi('POST', route('api.user.cart.shipping'), [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.fulfillment.0', 'The fulfillment is required.');
    }

    public function test_delivery_returns_422_when_the_shipping_slot_is_missing(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->signedApi('POST', route('api.user.cart.shipping'), [
            'fulfillment' => 'delivery',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.shipping_slot_id.0', 'The shipping slot is required.');
    }

    public function test_delivery_returns_422_when_the_shipping_slot_id_is_invalid(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->signedApi('POST', route('api.user.cart.shipping'), [
            'fulfillment' => 'delivery',
            'shipping_slot_id' => 'scheduled_not-a-slot',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.shipping_slot_id.0', 'The selected shipping slot is invalid.');
    }

    public function test_delivery_returns_422_when_the_shipping_slot_id_has_an_impossible_date(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->signedApi('POST', route('api.user.cart.shipping'), [
            'fulfillment' => 'delivery',
            'shipping_slot_id' => 'scheduled_2613321000',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.shipping_slot_id.0', 'The selected shipping slot is invalid.');
    }

    public function test_delivery_returns_404_when_the_address_belongs_to_another_buyer(): void
    {
        $buyer = User::factory()->create();
        $otherAddress = Address::factory()->preferred()->create();
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.shipping'), [
            'fulfillment' => 'delivery',
            'address_id' => $otherAddress->id,
            'shipping_slot_id' => 'priority',
        ])
            ->assertNotFound();
    }

    public function test_delivery_quotes_priority_ongkir_from_the_straight_line_distance(): void
    {
        $buyer = User::factory()->create();
        $product = $this->product(stock: 10);
        $this->cartWithProduct($buyer, $product, quantity: 1);
        $this->storeWithRates();
        $address = Address::factory()->preferred()->create([
            'user_id' => $buyer->id,
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.shipping'), [
            'fulfillment' => 'delivery',
            'shipping_slot_id' => 'priority',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Cart updated.')
            ->assertJsonPath('data.fulfillment', 'delivery')
            ->assertJsonPath('data.address_id', $address->id)
            ->assertJsonPath('data.shipping_method', 'priority')
            ->assertJsonPath('data.shipping_slot', null)
            ->assertJsonPath('data.distance_km', 0)
            ->assertJsonPath('data.shipping_cost', 15000)
            ->assertJsonPath('data.shipping_quotes.priority', 15000)
            ->assertJsonPath('data.shipping_quotes.scheduled', 10000)
            ->assertJsonMissingPath('data.scheduled_on')
            ->assertJsonMissingPath('data.shipping_ready')
            ->assertJsonMissingPath('data.shipping_unavailable_reason')
            ->assertJsonPath('data.total', 74400);

        $this->assertDatabaseHas('carts', [
            'user_id' => $buyer->id,
            'fulfillment' => CartFulfillment::Delivery->value,
            'address_id' => $address->id,
            'shipping_method' => ShippingMethod::Priority->value,
        ]);
    }

    public function test_delivery_uses_the_scheduled_price_when_that_method_is_selected(): void
    {
        $buyer = User::factory()->create();
        $this->storeWithRates();
        Address::factory()->preferred()->create([
            'user_id' => $buyer->id,
        ]);
        Sanctum::actingAs($buyer);

        $this->travelTo('2026-12-26 03:00:00');
        ShippingSetting::factory()->create();

        $this->signedApi('POST', route('api.user.cart.shipping'), [
            'fulfillment' => 'delivery',
            'shipping_slot_id' => 'scheduled_2612271000',
        ])
            ->assertOk()
            ->assertJsonPath('data.shipping_method', 'scheduled')
            ->assertJsonPath('data.shipping_slot.id', 'scheduled_2612271000')
            ->assertJsonPath('data.shipping_slot.date', '2026-12-27')
            ->assertJsonPath('data.shipping_slot.starts_at', '10:00')
            ->assertJsonPath('data.shipping_slot.label', '10.00–11.00')
            ->assertJsonMissingPath('data.scheduled_on')
            ->assertJsonPath('data.shipping_cost', 10000)
            ->assertJsonPath('data.shipping_quotes.priority', 15000)
            ->assertJsonPath('data.shipping_quotes.scheduled', 10000);

        $this->assertDatabaseHas('carts', [
            'user_id' => $buyer->id,
            'shipping_method' => ShippingMethod::Scheduled->value,
            'scheduled_on' => '2026-12-27',
            'shipping_slot_starts_at' => '10:00:00',
        ]);
    }

    public function test_a_shared_range_boundary_uses_the_first_matching_ongkir_rate(): void
    {
        $buyer = User::factory()->create();
        StoreSetting::factory()->create();
        ShippingRate::factory()->create([
            'min_km' => '0.00',
            'max_km' => '5.00',
            'priority_price' => 15000,
            'scheduled_price' => 10000,
        ]);
        ShippingRate::factory()->create([
            'min_km' => '5.00',
            'max_km' => '10.00',
            'priority_price' => 25000,
            'scheduled_price' => 18000,
        ]);
        Address::factory()->preferred()->create([
            'user_id' => $buyer->id,
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.shipping'), [
            'fulfillment' => 'delivery',
            'shipping_slot_id' => 'priority',
        ])
            ->assertOk()
            ->assertJsonPath('data.distance_km', 0)
            ->assertJsonPath('data.shipping_cost', 15000);
    }

    public function test_delivery_returns_422_when_the_buyer_has_no_address(): void
    {
        $buyer = User::factory()->create();
        $this->storeWithRates();
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.shipping'), [
            'fulfillment' => 'delivery',
            'shipping_slot_id' => 'priority',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.address_id.0', 'The delivery address is required.');
    }

    public function test_delivery_returns_422_when_the_address_has_no_map_pin(): void
    {
        $buyer = User::factory()->create();
        $this->storeWithRates();
        Address::factory()->preferred()->create([
            'user_id' => $buyer->id,
            'latitude' => null,
            'longitude' => null,
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.shipping'), [
            'fulfillment' => 'delivery',
            'shipping_slot_id' => 'priority',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.address_id.0', 'The delivery address needs a map pin.');

        $this->assertDatabaseMissing('carts', [
            'user_id' => $buyer->id,
            'fulfillment' => CartFulfillment::Delivery->value,
        ]);
    }

    public function test_delivery_returns_422_when_the_address_is_outside_the_ongkir_ranges(): void
    {
        $buyer = User::factory()->create();
        $this->storeWithRates();
        Address::factory()->preferred()->create([
            'user_id' => $buyer->id,
            'latitude' => -6.2000000,
            'longitude' => 106.8166660,
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.shipping'), [
            'fulfillment' => 'delivery',
            'shipping_slot_id' => 'priority',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.address_id.0', 'This address is outside the delivery range.');
    }

    public function test_buyer_can_choose_store_pickup_with_zero_ongkir(): void
    {
        $buyer = User::factory()->create();
        $product = $this->product(stock: 10);
        $this->cartWithProduct($buyer, $product, quantity: 1);
        $this->storeWithRates();
        Address::factory()->preferred()->create([
            'user_id' => $buyer->id,
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.shipping'), [
            'fulfillment' => 'pickup',
        ])
            ->assertOk()
            ->assertJsonPath('data.fulfillment', 'pickup')
            ->assertJsonPath('data.shipping_method', null)
            ->assertJsonPath('data.shipping_cost', 0)
            ->assertJsonPath('data.shipping_slot', null)
            ->assertJsonPath('data.shipping_quotes.priority', 15000)
            ->assertJsonPath('data.shipping_quotes.scheduled', 10000)
            ->assertJsonPath('data.pickup.address', 'Jl. Ahmad Yani, Pontianak')
            ->assertJsonPath('data.total', 74400);

        $this->assertDatabaseHas('carts', [
            'user_id' => $buyer->id,
            'fulfillment' => CartFulfillment::Pickup->value,
            'shipping_method' => null,
        ]);
    }

    public function test_pickup_returns_422_when_the_store_location_is_missing(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->signedApi('POST', route('api.user.cart.shipping'), [
            'fulfillment' => 'pickup',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.fulfillment.0', 'The store location is not configured.');
    }

    public function test_shipping_voucher_discounts_the_selected_ongkir(): void
    {
        $this->travelTo('2026-12-26 03:00:00');
        $buyer = User::factory()->create();
        $product = $this->product(stock: 10);
        $this->cartWithProduct($buyer, $product, quantity: 1);
        $this->storeWithRates();
        Address::factory()->preferred()->create([
            'user_id' => $buyer->id,
        ]);
        Voucher::factory()->create([
            'code' => 'SJSHIP20K',
            'apply_to' => VoucherApplyTo::Shipping,
            'value_type' => VoucherValueType::Fixed,
            'value' => 20000,
            'min_purchase' => null,
            'min_shipping_cost' => 10000,
            'starts_on' => '2026-12-01',
            'ends_on' => '2026-12-31',
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.shipping'), [
            'fulfillment' => 'delivery',
            'shipping_slot_id' => 'priority',
        ])->assertOk();

        $this->signedApi('GET', route('api.user.vouchers'))
            ->assertOk()
            ->assertJsonPath('data.vouchers.0.code', 'SJSHIP20K')
            ->assertJsonPath('data.vouchers.0.eligible', true);

        $this->signedApi('POST', route('api.user.cart.voucher'), ['code' => 'SJSHIP20K'])
            ->assertOk()
            ->assertJsonPath('data.coupon_code', 'SJSHIP20K')
            ->assertJsonPath('data.discount_amount', 15000)
            ->assertJsonPath('data.discount_applied_to', 'shipping')
            ->assertJsonPath('data.shipping_cost', 15000)
            ->assertJsonPath('data.total', 74400);
    }

    public function test_get_cart_clears_a_scheduled_slot_that_has_already_started(): void
    {
        $this->travelTo('2026-12-27 03:00:00');
        $buyer = User::factory()->create();
        $this->cartWithProduct($buyer, $this->product(stock: 10), quantity: 1);
        $this->storeWithRates();
        ShippingSetting::factory()->create();
        Address::factory()->preferred()->create([
            'user_id' => $buyer->id,
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.shipping'), [
            'fulfillment' => 'delivery',
            'shipping_slot_id' => 'scheduled_2612271200',
        ])
            ->assertOk()
            ->assertJsonPath('data.can_checkout', true)
            ->assertJsonPath('data.shipping_method', 'scheduled')
            ->assertJsonPath('data.shipping_slot.id', 'scheduled_2612271200');

        $this->travelTo('2026-12-27 08:58:00');

        $this->signedApi('GET', route('api.user.cart'))
            ->assertOk()
            ->assertJsonPath('data.can_checkout', false)
            ->assertJsonPath('data.fulfillment', 'delivery')
            ->assertJsonPath('data.shipping_method', null)
            ->assertJsonPath('data.shipping_slot', null)
            ->assertJsonPath('data.shipping_cost', 0);

        $this->assertDatabaseHas('carts', [
            'user_id' => $buyer->id,
            'fulfillment' => CartFulfillment::Delivery->value,
            'shipping_method' => null,
            'scheduled_on' => null,
            'shipping_slot_starts_at' => null,
        ]);

        $this->signedApi('POST', route('api.user.cart.checkout'), [
            'id' => Cart::query()->where('user_id', $buyer->id)->value('id'),
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.shipping_slot_id.0', 'The shipping slot is required.');
    }

    public function test_get_cart_shows_ongkir_quotes_before_a_shipping_method_is_chosen(): void
    {
        $buyer = User::factory()->create();
        $product = $this->product(stock: 10);
        $this->cartWithProduct($buyer, $product, quantity: 1);
        $this->storeWithRates();
        $address = Address::factory()->preferred()->create([
            'user_id' => $buyer->id,
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApi('GET', route('api.user.cart'))
            ->assertOk()
            ->assertJsonPath('data.fulfillment', null)
            ->assertJsonPath('data.address_id', $address->id)
            ->assertJsonPath('data.distance_km', 0)
            ->assertJsonPath('data.shipping_cost', 0)
            ->assertJsonPath('data.shipping_slot', null)
            ->assertJsonPath('data.shipping_quotes.priority', 15000)
            ->assertJsonPath('data.shipping_quotes.scheduled', 10000)
            ->assertJsonMissingPath('data.shipping_ready')
            ->assertJsonMissingPath('data.shipping_unavailable_reason');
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
