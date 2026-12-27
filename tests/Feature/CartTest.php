<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\GfProduct;
use App\Models\GfProductDetail;
use App\Models\GfProductPromoPrice;
use App\Models\GfProductSalePrice;
use App\Models\GfProductUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_returns_401_when_the_buyer_is_not_signed_in(): void
    {
        $this->signedApi('GET', route('api.user.cart'))
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated.');
    }

    public function test_empty_cart_cannot_be_checked_out(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->signedApi('GET', route('api.user.cart'))
            ->assertOk()
            ->assertExactJson([
                'success' => true,
                'message' => 'Cart retrieved.',
                'data' => [
                    'can_checkout' => false,
                    'coupon_code' => null,
                    'discount_amount' => 0,
                    'discount_applied_to' => null,
                    'reward_points_used' => 0,
                    'reward_discount' => 0,
                    'reward_points_balance' => 0,
                    'fulfillment' => null,
                    'address_id' => null,
                    'shipping_method' => null,
                    'scheduled_on' => null,
                    'shipping_slot' => null,
                    'distance_km' => null,
                    'shipping_cost' => 0,
                    'shipping_ready' => false,
                    'shipping_quotes' => [
                        'priority' => null,
                        'scheduled' => null,
                    ],
                    'shipping_unavailable_reason' => 'store_location_missing',
                    'priority_available' => true,
                    'pickup' => [
                        'address' => null,
                        'latitude' => null,
                        'longitude' => null,
                    ],
                    'items' => [],
                    'item_counts' => 0,
                    'total' => 0,
                ],
                'errors' => null,
            ]);
    }

    public function test_buyer_can_add_a_product_and_the_cart_does_not_expire(): void
    {
        $buyer = User::factory()->create();
        $product = $this->product(stock: 10);
        Sanctum::actingAs($buyer);
        $this->travelTo('2026-01-01 00:00:00');

        $response = $this->signedApi('POST', route('api.user.cart.add'), [
            'product_id' => $product->id,
            'unit' => 'pcs',
            'quantity' => 2,
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Cart updated.')
            ->assertJsonPath('data.can_checkout', true)
            ->assertJsonPath('data.coupon_code', null)
            ->assertJsonPath('data.item_counts', 2)
            ->assertJsonPath('data.total', 148800)
            ->assertJsonPath('data.items.0.product_id', $product->id)
            ->assertJsonPath('data.items.0.note', null)
            ->assertJsonPath('data.items.0.code', 'SMB0001')
            ->assertJsonPath('data.items.0.name', 'BERAS PULEN 5 KG')
            ->assertJsonPath('data.items.0.unit', 'PCS')
            ->assertJsonPath('data.items.0.quantity', 2)
            ->assertJsonMissingPath('data.items.0.stock')
            ->assertJsonPath('data.items.0.available_quantity', 10)
            ->assertJsonPath('data.items.0.unit_price', 74400)
            ->assertJsonPath('data.items.0.unit_promo_price', null)
            ->assertJsonPath('data.items.0.line_total', 148800)
            ->assertJsonPath('data.items.0.can_checkout', true);

        $itemId = $response->json('data.items.0.id');
        $this->assertIsString($itemId);
        $this->assertTrue(Str::isUlid($itemId));

        $this->assertDatabaseHas('cart_items', [
            'id' => $itemId,
            'gf_product_id' => $product->id,
            'unit' => 'PCS',
            'quantity' => 2,
            'note' => null,
        ]);

        $this->travelTo('2027-06-01 00:00:00');

        $this->signedApi('GET', route('api.user.cart'))
            ->assertOk()
            ->assertJsonPath('data.can_checkout', true)
            ->assertJsonPath('data.items.0.quantity', 2);
    }

    public function test_cart_returns_the_stored_coupon_code_and_item_note(): void
    {
        $buyer = User::factory()->create();
        $product = $this->product(stock: 10);
        $cart = Cart::factory()->create([
            'user_id' => $buyer->id,
            'coupon_code' => 'HEMAT25',
        ]);
        CartItem::factory()->create([
            'cart_id' => $cart->id,
            'gf_product_id' => $product->id,
            'unit' => 'PCS',
            'quantity' => 1,
            'note' => 'tolong pilihkan stok beras yang paling baru',
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApi('GET', route('api.user.cart'))
            ->assertOk()
            ->assertJsonPath('data.coupon_code', 'HEMAT25')
            ->assertJsonPath('data.discount_applied_to', null)
            ->assertJsonPath('data.items.0.note', 'tolong pilihkan stok beras yang paling baru')
            ->assertJsonPath('data.items.0.quantity', 1);
    }

    public function test_adding_the_same_product_and_unit_increases_the_quantity(): void
    {
        $buyer = User::factory()->create();
        $product = $this->product(stock: 10);
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.add'), [
            'product_id' => $product->id,
            'unit' => 'PCS',
            'quantity' => 2,
        ])->assertOk();

        $this->travel(1)->seconds();

        $this->signedApi('POST', route('api.user.cart.add'), [
            'product_id' => $product->id,
            'unit' => 'PCS',
            'quantity' => 3,
        ])->assertOk()
            ->assertJsonPath('data.items.0.quantity', 5)
            ->assertJsonPath('data.item_counts', 5)
            ->assertJsonPath('data.can_checkout', true);

        $this->assertSame(1, CartItem::query()->count());
    }

    public function test_add_returns_422_when_product_and_quantity_are_missing(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->signedApi('POST', route('api.user.cart.add'), [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.product_id.0', 'The product is required.')
            ->assertJsonPath('errors.unit.0', 'The unit is required.')
            ->assertJsonPath('errors.quantity.0', 'The quantity is required.');

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_add_returns_422_when_the_product_is_not_active(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $product = $this->product(stock: 10, status: 'Nonaktif');

        $this->signedApi('POST', route('api.user.cart.add'), [
            'product_id' => $product->id,
            'unit' => 'PCS',
            'quantity' => 1,
        ])->assertUnprocessable()
            ->assertJsonPath('errors.product_id.0', 'The selected product is not available.');

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_add_returns_422_when_the_requested_quantity_exceeds_stock(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $product = $this->product(stock: 2);

        $this->signedApi('POST', route('api.user.cart.add'), [
            'product_id' => $product->id,
            'unit' => 'DUS',
            'quantity' => 1,
        ])->assertUnprocessable()
            ->assertJsonPath('errors.quantity.0', 'Not enough stock.');

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_cart_cannot_be_checked_out_until_the_short_stock_item_is_removed(): void
    {
        $buyer = User::factory()->create();
        $rice = $this->product(stock: 10);
        $drink = $this->product(stock: 4, code: 'SMB0002', name: 'AIR MINERAL 600 ML');
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.add'), [
            'product_id' => $rice->id,
            'unit' => 'PCS',
            'quantity' => 2,
        ])->assertOk();

        $this->travel(1)->seconds();

        $added = $this->signedApi('POST', route('api.user.cart.add'), [
            'product_id' => $drink->id,
            'unit' => 'PCS',
            'quantity' => 2,
        ])->assertOk()
            ->assertJsonPath('data.can_checkout', true)
            ->assertJsonPath('data.item_counts', 4);

        $drinkItemId = $added->json('data.items.1.id');
        $drinkItem = CartItem::query()->findOrFail($drinkItemId);
        $drink->update(['stock' => 1]);

        $this->travel(1)->seconds();

        $this->signedApi('GET', route('api.user.cart'))
            ->assertOk()
            ->assertJsonPath('data.can_checkout', false)
            ->assertJsonPath('data.items.0.can_checkout', true)
            ->assertJsonPath('data.items.1.quantity', 2)
            ->assertJsonPath('data.items.1.available_quantity', 1)
            ->assertJsonPath('data.items.1.can_checkout', false);

        $this->travel(1)->seconds();

        $this->signedApi('POST', route('api.user.cart.item.remove'), [
            'ids' => [$drinkItemId],
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Cart items removed.')
            ->assertJsonPath('data.can_checkout', true)
            ->assertJsonPath('data.item_counts', 2)
            ->assertJsonCount(1, 'data.items');

        $this->assertModelMissing($drinkItem);
        $this->assertDatabaseHas('cart_items', [
            'gf_product_id' => $rice->id,
            'quantity' => 2,
        ]);
    }

    public function test_an_item_that_is_entirely_out_of_stock_blocks_checkout(): void
    {
        $buyer = User::factory()->create();
        $product = $this->product(stock: 3);
        Sanctum::actingAs($buyer);

        $added = $this->signedApi('POST', route('api.user.cart.add'), [
            'product_id' => $product->id,
            'unit' => 'PCS',
            'quantity' => 1,
        ])->assertOk();

        $product->update(['stock' => 0]);

        $this->travel(1)->seconds();

        $this->signedApi('GET', route('api.user.cart'))
            ->assertOk()
            ->assertJsonPath('data.can_checkout', false)
            ->assertJsonPath('data.items.0.available_quantity', 0)
            ->assertJsonPath('data.items.0.can_checkout', false);

        $this->travel(1)->seconds();

        $this->signedApi('POST', route('api.user.cart.item.remove'), [
            'ids' => [$added->json('data.items.0.id')],
        ])
            ->assertOk()
            ->assertJsonPath('data.can_checkout', false)
            ->assertJsonPath('data.item_counts', 0)
            ->assertJsonCount(0, 'data.items');
    }

    public function test_update_returns_422_when_the_cart_item_id_is_missing(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->signedApi('POST', route('api.user.cart.item.update'), [
            'quantity' => 2,
        ])->assertUnprocessable()
            ->assertJsonPath('errors.id.0', 'The cart item is required.');
    }

    public function test_remove_returns_422_when_the_cart_item_ids_are_missing(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->signedApi('POST', route('api.user.cart.item.remove'), [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.ids.0', 'The cart items are required.');
    }

    public function test_remove_returns_422_when_a_cart_item_id_is_invalid(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->signedApi('POST', route('api.user.cart.item.remove'), [
            'ids' => ['not-a-ulid'],
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors', [
                'ids.0' => ['The cart item is invalid.'],
            ]);
    }

    public function test_buyer_can_remove_several_cart_items(): void
    {
        $buyer = User::factory()->create();
        $rice = $this->product(stock: 10);
        $drink = $this->product(stock: 4, code: 'SMB0002', name: 'AIR MINERAL 600 ML');
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.add'), [
            'product_id' => $rice->id,
            'unit' => 'PCS',
            'quantity' => 1,
        ])->assertOk();

        $this->travel(1)->seconds();

        $added = $this->signedApi('POST', route('api.user.cart.add'), [
            'product_id' => $drink->id,
            'unit' => 'PCS',
            'quantity' => 1,
        ])->assertOk();

        $riceItem = CartItem::query()->findOrFail($added->json('data.items.0.id'));
        $drinkItem = CartItem::query()->findOrFail($added->json('data.items.1.id'));

        $this->travel(1)->seconds();

        $this->signedApi('POST', route('api.user.cart.item.remove'), [
            'ids' => [$riceItem->id, $drinkItem->id],
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Cart items removed.')
            ->assertJsonPath('data.item_counts', 0)
            ->assertJsonCount(0, 'data.items');

        $this->assertModelMissing($riceItem);
        $this->assertModelMissing($drinkItem);
    }

    public function test_note_returns_401_when_the_buyer_is_not_signed_in(): void
    {
        $this->signedApi('POST', route('api.user.cart.item.note'), [
            'id' => '01gd4d3tgrrfqeda94gdbtdk5c',
            'note' => 'tolong pilihkan stok beras yang paling baru',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated.');
    }

    public function test_buyer_can_save_a_cart_item_note(): void
    {
        $buyer = User::factory()->create();
        $product = $this->product(stock: 10);
        Sanctum::actingAs($buyer);

        $added = $this->signedApi('POST', route('api.user.cart.add'), [
            'product_id' => $product->id,
            'unit' => 'PCS',
            'quantity' => 2,
        ])->assertOk();

        $itemId = $added->json('data.items.0.id');

        $this->travel(1)->seconds();

        $this->signedApi('POST', route('api.user.cart.item.note'), [
            'id' => $itemId,
            'note' => 'tolong pilihkan stok beras yang paling baru',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Cart updated.')
            ->assertJsonPath('data.items.0.id', $itemId)
            ->assertJsonPath('data.items.0.note', 'tolong pilihkan stok beras yang paling baru')
            ->assertJsonPath('data.items.0.quantity', 2);

        $this->assertDatabaseHas('cart_items', [
            'id' => $itemId,
            'quantity' => 2,
            'note' => 'tolong pilihkan stok beras yang paling baru',
        ]);
    }

    public function test_buyer_can_clear_a_cart_item_note(): void
    {
        $buyer = User::factory()->create();
        $product = $this->product(stock: 10);
        $cart = Cart::factory()->create(['user_id' => $buyer->id]);
        $item = CartItem::factory()->create([
            'cart_id' => $cart->id,
            'gf_product_id' => $product->id,
            'unit' => 'PCS',
            'quantity' => 1,
            'note' => 'tolong pilihkan stok beras yang paling baru',
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.item.note'), [
            'id' => $item->id,
            'note' => null,
        ])
            ->assertOk()
            ->assertJsonPath('data.items.0.note', null);

        $this->assertDatabaseHas('cart_items', [
            'id' => $item->id,
            'note' => null,
        ]);
    }

    public function test_note_returns_422_when_the_cart_item_id_and_note_are_missing(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->signedApi('POST', route('api.user.cart.item.note'), [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.id.0', 'The cart item is required.')
            ->assertJsonPath('errors.note.0', 'The note is required.');
    }

    public function test_note_returns_422_when_the_note_is_longer_than_1000_characters(): void
    {
        $buyer = User::factory()->create();
        $product = $this->product(stock: 10);
        Sanctum::actingAs($buyer);

        $added = $this->signedApi('POST', route('api.user.cart.add'), [
            'product_id' => $product->id,
            'unit' => 'PCS',
            'quantity' => 1,
        ])->assertOk();

        $itemId = $added->json('data.items.0.id');

        $this->travel(1)->seconds();

        $this->signedApi('POST', route('api.user.cart.item.note'), [
            'id' => $itemId,
            'note' => str_repeat('a', 1001),
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.note.0', 'The note may not be greater than 1000 characters.');

        $this->assertDatabaseHas('cart_items', [
            'id' => $itemId,
            'note' => null,
        ]);
    }

    public function test_updating_quantity_keeps_the_cart_item_note(): void
    {
        $buyer = User::factory()->create();
        $product = $this->product(stock: 10);
        $cart = Cart::factory()->create(['user_id' => $buyer->id]);
        $item = CartItem::factory()->create([
            'cart_id' => $cart->id,
            'gf_product_id' => $product->id,
            'unit' => 'PCS',
            'quantity' => 1,
            'note' => 'tolong pilihkan stok beras yang paling baru',
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.item.update'), [
            'id' => $item->id,
            'quantity' => 2,
        ])
            ->assertOk()
            ->assertJsonPath('data.items.0.quantity', 2)
            ->assertJsonPath('data.items.0.note', 'tolong pilihkan stok beras yang paling baru');

        $this->assertDatabaseHas('cart_items', [
            'id' => $item->id,
            'quantity' => 2,
            'note' => 'tolong pilihkan stok beras yang paling baru',
        ]);
    }

    public function test_buyer_can_lower_a_quantity_back_to_the_available_stock(): void
    {
        $buyer = User::factory()->create();
        $product = $this->product(stock: 5);
        Sanctum::actingAs($buyer);

        $added = $this->signedApi('POST', route('api.user.cart.add'), [
            'product_id' => $product->id,
            'unit' => 'PCS',
            'quantity' => 4,
        ])->assertOk();

        $product->update(['stock' => 2]);
        $itemId = $added->json('data.items.0.id');

        $this->travel(1)->seconds();

        $this->signedApi('POST', route('api.user.cart.item.update'), [
            'id' => $itemId,
            'quantity' => 2,
        ])->assertOk()
            ->assertJsonPath('data.can_checkout', true)
            ->assertJsonPath('data.items.0.quantity', 2);

        $this->assertDatabaseHas('cart_items', [
            'id' => $itemId,
            'quantity' => 2,
        ]);
    }

    public function test_another_buyer_cannot_change_a_cart_item(): void
    {
        $owner = User::factory()->create();
        $product = $this->product(stock: 5);
        Sanctum::actingAs($owner);

        $added = $this->signedApi('POST', route('api.user.cart.add'), [
            'product_id' => $product->id,
            'unit' => 'PCS',
            'quantity' => 1,
        ])->assertOk();

        $itemId = $added->json('data.items.0.id');
        Sanctum::actingAs(User::factory()->create());

        $this->travel(1)->seconds();

        $this->signedApi('POST', route('api.user.cart.item.remove'), [
            'ids' => [$itemId],
        ])->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', '')
            ->assertJsonPath('data', null)
            ->assertJsonPath('errors', null);

        $this->travel(1)->seconds();

        $this->signedApi('POST', route('api.user.cart.item.update'), [
            'id' => $itemId,
            'quantity' => 2,
        ])->assertNotFound();

        $this->travel(1)->seconds();

        $this->signedApi('POST', route('api.user.cart.item.note'), [
            'id' => $itemId,
            'note' => 'tolong pilihkan stok beras yang paling baru',
        ])->assertNotFound();

        $this->assertDatabaseHas('cart_items', [
            'id' => $itemId,
            'quantity' => 1,
            'note' => null,
        ]);
    }

    public function test_remove_returns_404_when_any_id_belongs_to_another_buyer(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $product = $this->product(stock: 5);
        $ownerCart = Cart::factory()->create(['user_id' => $owner->id]);
        $otherCart = Cart::factory()->create(['user_id' => $other->id]);
        $ownerItem = CartItem::factory()->create([
            'cart_id' => $ownerCart->id,
            'gf_product_id' => $product->id,
            'unit' => 'PCS',
            'quantity' => 1,
        ]);
        $otherItem = CartItem::factory()->create([
            'cart_id' => $otherCart->id,
            'gf_product_id' => $product->id,
            'unit' => 'PCS',
            'quantity' => 1,
        ]);
        Sanctum::actingAs($owner);

        $this->signedApi('POST', route('api.user.cart.item.remove'), [
            'ids' => [$ownerItem->id, $otherItem->id],
        ])->assertNotFound();

        $this->assertModelExists($ownerItem);
        $this->assertModelExists($otherItem);
    }

    public function test_bulk_unit_uses_its_conversion_and_bulk_price(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $product = $this->product(stock: 24);
        GfProductPromoPrice::factory()->create([
            'gf_product_id' => $product->id,
            'level' => 2,
            'amount' => 800000,
            'starts_on' => null,
            'ends_on' => null,
        ]);

        $this->signedApi('POST', route('api.user.cart.add'), [
            'product_id' => $product->id,
            'unit' => 'DUS',
            'quantity' => 2,
        ])->assertOk()
            ->assertJsonPath('data.can_checkout', true)
            ->assertJsonPath('data.items.0.unit', 'DUS')
            ->assertJsonPath('data.items.0.quantity', 2)
            ->assertJsonPath('data.items.0.unit_price', 892200)
            ->assertJsonPath('data.items.0.unit_promo_price', 800000)
            ->assertJsonPath('data.items.0.line_total', 1600000)
            ->assertJsonMissingPath('data.items.0.stock')
            ->assertJsonPath('data.items.0.available_quantity', 2);
    }

    private function product(int $stock, string $status = 'Aktif', string $code = 'SMB0001', string $name = 'BERAS PULEN 5 KG'): GfProduct
    {
        $product = GfProduct::factory()->create([
            'code' => $code,
            'name' => $name,
            'status' => $status,
            'base_unit' => 'PCS',
            'stock' => $stock,
        ]);

        GfProductUnit::factory()->create([
            'gf_product_id' => $product->id,
            'position' => 1,
            'name' => 'PCS',
            'conversion' => 1,
        ]);
        GfProductUnit::factory()->create([
            'gf_product_id' => $product->id,
            'position' => 2,
            'name' => 'DUS',
            'conversion' => 12,
        ]);
        GfProductSalePrice::factory()->create([
            'gf_product_id' => $product->id,
            'level' => 1,
            'unit' => 'PCS',
            'amount' => 74400,
        ]);
        GfProductSalePrice::factory()->create([
            'gf_product_id' => $product->id,
            'level' => 2,
            'unit' => 'DUS',
            'amount' => 892200,
        ]);
        GfProductDetail::factory()->create([
            'gf_product_id' => $product->id,
            'image_disk' => null,
            'image_path' => null,
        ]);

        return $product;
    }
}
