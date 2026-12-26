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

class VoucherCartTest extends TestCase
{
    use RefreshDatabase;

    public function test_voucher_list_returns_401_when_the_buyer_is_not_signed_in(): void
    {
        $this->signedApi('GET', route('api.user.vouchers'))
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated.');
    }

    public function test_apply_voucher_returns_401_when_the_buyer_is_not_signed_in(): void
    {
        $this->signedApi('POST', route('api.user.cart.voucher'), ['code' => 'SJNEWYEAR10K'])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated.');
    }

    public function test_remove_voucher_returns_401_when_the_buyer_is_not_signed_in(): void
    {
        $this->signedApi('POST', route('api.user.cart.voucher.remove'))
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated.');
    }

    public function test_voucher_list_returns_current_vouchers_for_the_picker(): void
    {
        $this->travelTo('2026-12-26 03:00:00');
        $buyer = User::factory()->create();
        $product = $this->product(stock: 10);
        $this->cartWithProduct($buyer, $product, quantity: 2);
        Sanctum::actingAs($buyer);

        Voucher::factory()->create([
            'code' => 'SJSHIP20K',
            'apply_to' => VoucherApplyTo::Shipping,
            'value_type' => VoucherValueType::Fixed,
            'value' => 20000,
            'max_amount' => null,
            'min_purchase' => null,
            'starts_on' => '2026-12-01',
            'ends_on' => '2026-12-31',
        ]);
        Voucher::factory()->create([
            'code' => 'SJMIN250',
            'apply_to' => VoucherApplyTo::Cart,
            'value_type' => VoucherValueType::Fixed,
            'value' => 25000,
            'min_purchase' => 250000,
            'starts_on' => '2026-12-01',
            'ends_on' => '2026-12-30',
        ]);
        Voucher::factory()->create([
            'code' => 'SJEXPIRED',
            'ends_on' => '2026-12-25',
        ]);
        Voucher::factory()->create([
            'code' => 'SJFUTURE',
            'starts_on' => '2026-12-27',
            'ends_on' => '2026-12-31',
        ]);
        Voucher::factory()->create([
            'code' => 'SJUSEDUP',
            'usage_limit' => 1,
            'used_count' => 1,
        ]);

        $this->signedApi('GET', route('api.user.vouchers'))
            ->assertOk()
            ->assertJsonPath('message', 'Vouchers retrieved.')
            ->assertJsonPath('data.vouchers.0.code', 'SJSHIP20K')
            ->assertJsonPath('data.vouchers.0.apply_to', 'shipping')
            ->assertJsonPath('data.vouchers.0.value', 20000)
            ->assertJsonPath('data.vouchers.0.eligible', true)
            ->assertJsonPath('data.vouchers.0.selected', false)
            ->assertJsonPath('data.vouchers.1.code', 'SJMIN250')
            ->assertJsonPath('data.vouchers.1.eligible', false)
            ->assertJsonPath('data.vouchers.1.min_purchase', 250000)
            ->assertJsonPath('data.vouchers.1.ends_on', '2026-12-30')
            ->assertJsonCount(2, 'data.vouchers');
    }

    public function test_apply_voucher_returns_422_when_the_code_is_missing(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->signedApi('POST', route('api.user.cart.voucher'), [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.code.0', 'The voucher code is required.');
    }

    public function test_apply_voucher_returns_422_when_the_code_is_unknown(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->signedApi('POST', route('api.user.cart.voucher'), ['code' => 'SJUNKNOWN'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'The selected voucher is invalid.')
            ->assertJsonPath('errors.code.0', 'The selected voucher is invalid.');
    }

    public function test_buyer_can_apply_a_fixed_cart_voucher(): void
    {
        $this->travelTo('2026-12-26 03:00:00');
        $buyer = User::factory()->create();
        $product = $this->product(stock: 10);
        $this->cartWithProduct($buyer, $product, quantity: 2);
        $voucher = Voucher::factory()->create([
            'code' => 'SJNEWYEAR10K',
            'apply_to' => VoucherApplyTo::Cart,
            'value_type' => VoucherValueType::Fixed,
            'value' => 10000,
            'min_purchase' => 100000,
            'starts_on' => '2026-12-25',
            'ends_on' => '2027-01-07',
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.voucher'), ['code' => 'sjnewyear10k'])
            ->assertOk()
            ->assertJsonPath('message', 'Voucher applied.')
            ->assertJsonPath('data.coupon_code', 'SJNEWYEAR10K')
            ->assertJsonPath('data.discount_amount', 10000)
            ->assertJsonPath('data.discount_applied_to', 'cart')
            ->assertJsonPath('data.total', 148800);

        $this->assertDatabaseHas('carts', [
            'user_id' => $buyer->id,
            'coupon_code' => $voucher->code,
        ]);
        $this->assertSame(0, $voucher->fresh()->used_count);

        $this->signedApi('GET', route('api.user.vouchers'))
            ->assertOk()
            ->assertJsonPath('data.vouchers.0.code', 'SJNEWYEAR10K')
            ->assertJsonPath('data.vouchers.0.selected', true)
            ->assertJsonPath('data.vouchers.0.eligible', true);
    }

    public function test_percentage_voucher_discount_is_capped_by_the_max_amount(): void
    {
        $buyer = User::factory()->create();
        $product = $this->product(stock: 10);
        $this->cartWithProduct($buyer, $product, quantity: 2);
        Voucher::factory()->create([
            'code' => 'SJPROD25',
            'apply_to' => VoucherApplyTo::Products,
            'value_type' => VoucherValueType::Percentage,
            'value' => 25,
            'max_amount' => 25000,
            'min_purchase' => 10000,
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.voucher'), ['code' => 'SJPROD25'])
            ->assertOk()
            ->assertJsonPath('data.coupon_code', 'SJPROD25')
            ->assertJsonPath('data.discount_amount', 25000)
            ->assertJsonPath('data.discount_applied_to', 'products')
            ->assertJsonPath('data.total', 148800);
    }

    public function test_apply_voucher_returns_422_when_the_cart_does_not_meet_the_minimum(): void
    {
        $buyer = User::factory()->create();
        $product = $this->product(stock: 10);
        $this->cartWithProduct($buyer, $product, quantity: 1);
        Voucher::factory()->create([
            'code' => 'SJMIN250',
            'value' => 25000,
            'min_purchase' => 250000,
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.voucher'), ['code' => 'SJMIN250'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'This voucher does not meet the cart requirements.')
            ->assertJsonPath('errors.code.0', 'This voucher does not meet the cart requirements.');

        $this->assertDatabaseHas('carts', [
            'user_id' => $buyer->id,
            'coupon_code' => null,
        ]);
    }

    public function test_selected_item_voucher_applies_only_when_the_product_is_in_the_cart(): void
    {
        $buyer = User::factory()->create();
        $rice = $this->product(stock: 10);
        $drink = $this->product(stock: 10, code: 'SMB0002', name: 'TEH BOTOL');
        $this->cartWithProduct($buyer, $rice, quantity: 1);
        $voucher = Voucher::factory()->create([
            'code' => 'SJITEM10K',
            'apply_to' => VoucherApplyTo::Items,
            'value' => 10000,
            'min_purchase' => null,
        ]);
        $voucher->products()->attach($drink->id);
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.voucher'), ['code' => 'SJITEM10K'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'This voucher does not meet the cart requirements.');

        CartItem::factory()->create([
            'cart_id' => Cart::query()->where('user_id', $buyer->id)->value('id'),
            'gf_product_id' => $drink->id,
            'unit' => 'PCS',
            'quantity' => 1,
        ]);

        $this->signedApi('POST', route('api.user.cart.voucher'), ['code' => 'SJITEM10K'])
            ->assertOk()
            ->assertJsonPath('data.coupon_code', 'SJITEM10K')
            ->assertJsonPath('data.discount_amount', 10000)
            ->assertJsonPath('data.discount_applied_to', 'items');
    }

    public function test_category_voucher_discounts_only_matching_cart_lines(): void
    {
        $buyer = User::factory()->create();
        $rice = $this->product(stock: 10, groupId: 1);
        $drink = $this->product(stock: 10, code: 'SMB0002', name: 'TEH BOTOL', groupId: 4);
        $cart = $this->cartWithProduct($buyer, $rice, quantity: 1);
        CartItem::factory()->create([
            'cart_id' => $cart->id,
            'gf_product_id' => $drink->id,
            'unit' => 'PCS',
            'quantity' => 1,
        ]);
        $voucher = Voucher::factory()->create([
            'code' => 'SJDRINK12',
            'apply_to' => VoucherApplyTo::Categories,
            'value_type' => VoucherValueType::Percentage,
            'value' => 12,
            'max_amount' => 12000,
            'min_purchase' => 50000,
        ]);
        $voucher->categories()->create(['group_id' => 4]);
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.voucher'), ['code' => 'SJDRINK12'])
            ->assertOk()
            ->assertJsonPath('data.coupon_code', 'SJDRINK12')
            ->assertJsonPath('data.discount_amount', 8928)
            ->assertJsonPath('data.discount_applied_to', 'categories')
            ->assertJsonPath('data.total', 148800);
    }

    public function test_shipping_voucher_is_stored_without_changing_the_product_total(): void
    {
        $buyer = User::factory()->create();
        $product = $this->product(stock: 10);
        $this->cartWithProduct($buyer, $product, quantity: 1);
        Voucher::factory()->create([
            'code' => 'SJSHIP20K',
            'apply_to' => VoucherApplyTo::Shipping,
            'value' => 20000,
            'min_purchase' => null,
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.voucher'), ['code' => 'SJSHIP20K'])
            ->assertOk()
            ->assertJsonPath('data.coupon_code', 'SJSHIP20K')
            ->assertJsonPath('data.discount_amount', 0)
            ->assertJsonPath('data.discount_applied_to', 'shipping')
            ->assertJsonPath('data.total', 74400);
    }

    public function test_buyer_can_remove_the_applied_voucher(): void
    {
        $buyer = User::factory()->create();
        $product = $this->product(stock: 10);
        $cart = $this->cartWithProduct($buyer, $product, quantity: 2);
        $cart->update(['coupon_code' => 'SJNEWYEAR10K']);
        Voucher::factory()->create([
            'code' => 'SJNEWYEAR10K',
            'value' => 10000,
            'min_purchase' => 100000,
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.voucher.remove'))
            ->assertOk()
            ->assertJsonPath('message', 'Voucher removed.')
            ->assertJsonPath('data.coupon_code', null)
            ->assertJsonPath('data.discount_amount', 0)
            ->assertJsonPath('data.discount_applied_to', null);

        $this->assertDatabaseHas('carts', [
            'id' => $cart->id,
            'coupon_code' => null,
        ]);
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

    private function product(
        int $stock,
        string $code = 'SMB0001',
        string $name = 'BERAS PULEN 5 KG',
        int $groupId = 1,
    ): GfProduct {
        $product = GfProduct::factory()->create([
            'code' => $code,
            'name' => $name,
            'group_id' => $groupId,
            'group_name' => $groupId === 4 ? 'MINUMAN' : 'BERAS & TEPUNG',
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
