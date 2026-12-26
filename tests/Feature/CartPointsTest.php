<?php

namespace Tests\Feature;

use App\Enums\VoucherApplyTo;
use App\Enums\VoucherValueType;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\GfProduct;
use App\Models\GfProductDetail;
use App\Models\GfProductSalePrice;
use App\Models\GfProductUnit;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CartPointsTest extends TestCase
{
    use RefreshDatabase;

    public function test_apply_points_returns_401_when_the_buyer_is_not_signed_in(): void
    {
        $this->signedApi('POST', route('api.user.cart.points'), [
            'points' => 10,
        ])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated.');
    }

    public function test_remove_points_returns_401_when_the_buyer_is_not_signed_in(): void
    {
        $this->signedApi('POST', route('api.user.cart.points.remove'))
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated.');
    }

    public function test_buyer_can_apply_reward_points_at_100_rupiah_each(): void
    {
        $buyer = User::factory()->withRewardPoints(25)->create();
        $product = $this->product(stock: 10);
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.add'), [
            'product_id' => $product->id,
            'unit' => 'PCS',
            'quantity' => 2,
        ])->assertOk();

        $this->travel(1)->seconds();

        $this->signedApi('POST', route('api.user.cart.points'), [
            'points' => 10,
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Cart updated.')
            ->assertJsonPath('data.reward_points_used', 10)
            ->assertJsonPath('data.reward_discount', 1000)
            ->assertJsonPath('data.reward_points_balance', 25)
            ->assertJsonPath('data.total', 148800);

        $this->assertDatabaseHas('carts', [
            'user_id' => $buyer->id,
            'reward_points' => 10,
        ]);
        $this->assertSame(25, $buyer->fresh()->reward_points);
    }

    public function test_buyer_can_remove_applied_reward_points(): void
    {
        $buyer = User::factory()->withRewardPoints(25)->create();
        $product = $this->product(stock: 10);
        $cart = Cart::factory()->create([
            'user_id' => $buyer->id,
            'reward_points' => 10,
        ]);
        CartItem::factory()->create([
            'cart_id' => $cart->id,
            'gf_product_id' => $product->id,
            'unit' => 'PCS',
            'quantity' => 2,
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.points.remove'))
            ->assertOk()
            ->assertJsonPath('message', 'Cart updated.')
            ->assertJsonPath('data.reward_points_used', 0)
            ->assertJsonPath('data.reward_discount', 0)
            ->assertJsonPath('data.reward_points_balance', 25)
            ->assertJsonPath('data.total', 148800);

        $this->assertDatabaseHas('carts', [
            'id' => $cart->id,
            'reward_points' => 0,
        ]);
        $this->assertSame(25, $buyer->fresh()->reward_points);
    }

    public function test_apply_points_returns_422_when_points_are_missing(): void
    {
        Sanctum::actingAs(User::factory()->withRewardPoints(25)->create());

        $this->signedApi('POST', route('api.user.cart.points'), [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.points.0', 'The reward points are required.');
    }

    public function test_apply_points_returns_422_when_points_are_not_an_integer(): void
    {
        Sanctum::actingAs(User::factory()->withRewardPoints(25)->create());

        $this->signedApi('POST', route('api.user.cart.points'), [
            'points' => 'ten',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.points.0', 'The reward points must be an integer.');
    }

    public function test_apply_points_returns_422_when_points_are_below_1(): void
    {
        Sanctum::actingAs(User::factory()->withRewardPoints(25)->create());

        $this->signedApi('POST', route('api.user.cart.points'), [
            'points' => 0,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.points.0', 'The reward points must be at least 1.');
    }

    public function test_apply_points_returns_422_when_points_exceed_the_maximum(): void
    {
        Sanctum::actingAs(User::factory()->withRewardPoints(25)->create());

        $this->signedApi('POST', route('api.user.cart.points'), [
            'points' => 42949673,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.points.0', 'The reward points may not be greater than 42949672.');
    }

    public function test_apply_points_returns_422_when_the_cart_has_no_items(): void
    {
        Sanctum::actingAs(User::factory()->withRewardPoints(25)->create());

        $this->signedApi('POST', route('api.user.cart.points'), [
            'points' => 10,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Add an item to the cart before using reward points.')
            ->assertJsonPath('errors.points.0', 'Add an item to the cart before using reward points.');
    }

    public function test_apply_points_returns_422_when_the_buyer_does_not_have_enough_points(): void
    {
        $buyer = User::factory()->withRewardPoints(5)->create();
        $product = $this->product(stock: 10);
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.add'), [
            'product_id' => $product->id,
            'unit' => 'PCS',
            'quantity' => 1,
        ])->assertOk();

        $this->travel(1)->seconds();

        $this->signedApi('POST', route('api.user.cart.points'), [
            'points' => 10,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'You do not have enough reward points.')
            ->assertJsonPath('errors.points.0', 'You do not have enough reward points.');

        $this->assertDatabaseHas('carts', [
            'user_id' => $buyer->id,
            'reward_points' => 0,
        ]);
        $this->assertSame(5, $buyer->fresh()->reward_points);
    }

    public function test_apply_points_returns_422_when_the_discount_exceeds_the_cart_total(): void
    {
        $buyer = User::factory()->withRewardPoints(800)->create();
        $product = $this->product(stock: 10);
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.add'), [
            'product_id' => $product->id,
            'unit' => 'PCS',
            'quantity' => 1,
        ])->assertOk();

        $this->travel(1)->seconds();

        $this->signedApi('POST', route('api.user.cart.points'), [
            'points' => 745,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Reward points cannot exceed the cart total.')
            ->assertJsonPath('errors.points.0', 'Reward points cannot exceed the cart total.');

        $this->assertDatabaseHas('carts', [
            'user_id' => $buyer->id,
            'reward_points' => 0,
        ]);
    }

    public function test_apply_points_returns_422_when_the_discount_exceeds_the_total_after_the_voucher(): void
    {
        $this->travelTo('2026-12-26 03:00:00');
        $buyer = User::factory()->withRewardPoints(1500)->create();
        $product = $this->product(stock: 10);
        $cart = Cart::factory()->create([
            'user_id' => $buyer->id,
            'coupon_code' => 'SJNEWYEAR10K',
        ]);
        CartItem::factory()->create([
            'cart_id' => $cart->id,
            'gf_product_id' => $product->id,
            'unit' => 'PCS',
            'quantity' => 2,
        ]);
        Voucher::factory()->create([
            'code' => 'SJNEWYEAR10K',
            'apply_to' => VoucherApplyTo::Cart,
            'value_type' => VoucherValueType::Fixed,
            'value' => 10000,
            'min_purchase' => 100000,
            'starts_on' => '2026-12-25',
            'ends_on' => '2027-01-07',
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.points'), [
            'points' => 1389,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Reward points cannot exceed the cart total.')
            ->assertJsonPath('errors.points.0', 'Reward points cannot exceed the cart total.');

        $this->assertDatabaseHas('carts', [
            'id' => $cart->id,
            'reward_points' => 0,
        ]);
    }

    public function test_applying_a_voucher_clamps_points_to_the_remaining_total(): void
    {
        $this->travelTo('2026-12-26 03:00:00');
        $buyer = User::factory()->withRewardPoints(1500)->create();
        $product = $this->product(stock: 10);
        $cart = Cart::factory()->create([
            'user_id' => $buyer->id,
            'reward_points' => 1488,
        ]);
        CartItem::factory()->create([
            'cart_id' => $cart->id,
            'gf_product_id' => $product->id,
            'unit' => 'PCS',
            'quantity' => 2,
        ]);
        Voucher::factory()->create([
            'code' => 'SJNEWYEAR10K',
            'apply_to' => VoucherApplyTo::Cart,
            'value_type' => VoucherValueType::Fixed,
            'value' => 10000,
            'min_purchase' => 100000,
            'starts_on' => '2026-12-25',
            'ends_on' => '2027-01-07',
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.voucher'), [
            'code' => 'SJNEWYEAR10K',
        ])
            ->assertOk()
            ->assertJsonPath('data.discount_amount', 10000)
            ->assertJsonPath('data.total', 148800)
            ->assertJsonPath('data.reward_points_used', 1388)
            ->assertJsonPath('data.reward_discount', 138800)
            ->assertJsonPath('data.reward_points_balance', 1500);

        $this->assertDatabaseHas('carts', [
            'id' => $cart->id,
            'coupon_code' => 'SJNEWYEAR10K',
            'reward_points' => 1388,
        ]);
    }

    public function test_lowering_the_cart_total_clamps_applied_points_to_the_new_total(): void
    {
        $buyer = User::factory()->withRewardPoints(1000)->create();
        $product = $this->product(stock: 10);
        $cart = Cart::factory()->create([
            'user_id' => $buyer->id,
            'reward_points' => 1000,
        ]);
        $item = CartItem::factory()->create([
            'cart_id' => $cart->id,
            'gf_product_id' => $product->id,
            'unit' => 'PCS',
            'quantity' => 2,
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.item.update'), [
            'id' => $item->id,
            'quantity' => 1,
        ])
            ->assertOk()
            ->assertJsonPath('data.total', 74400)
            ->assertJsonPath('data.reward_points_used', 744)
            ->assertJsonPath('data.reward_discount', 74400)
            ->assertJsonPath('data.reward_points_balance', 1000);

        $this->assertDatabaseHas('carts', [
            'id' => $cart->id,
            'reward_points' => 744,
        ]);
        $this->assertSame(1000, $buyer->fresh()->reward_points);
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
