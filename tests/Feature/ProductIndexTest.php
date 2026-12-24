<?php

namespace Tests\Feature;

use App\Models\GfCategoryImage;
use App\Models\GfProduct;
use App\Models\GfProductPromoPrice;
use App\Models\GfProductSalePrice;
use App\Models\GfProductUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_categories_used_by_active_products(): void
    {
        GfProduct::factory()->create(['status' => 'Aktif', 'group_id' => 4, 'group_name' => 'MINUMAN']);
        GfProduct::factory()->create(['status' => 'Aktif', 'group_id' => 1, 'group_name' => 'BERAS & TEPUNG']);
        GfProduct::factory()->create(['status' => 'Aktif', 'group_id' => 1, 'group_name' => 'BERAS & TEPUNG']);
        GfProduct::factory()->create(['status' => 'Nonaktif', 'group_id' => 9, 'group_name' => 'SABUN']);
        GfProduct::factory()->create(['status' => 'Aktif', 'group_id' => 0, 'group_name' => '']);
        GfCategoryImage::factory()->create([
            'group_id' => 1,
            'image_disk' => 'public',
            'image_path' => 'images/categories/1/rice.webp',
        ]);

        $this->signedApi('GET', route('api.products.categories'))
            ->assertOk()
            ->assertExactJson([
                'success' => true,
                'message' => 'Categories retrieved.',
                'data' => [
                    'categories' => [
                        [
                            'name' => 'BERAS & TEPUNG',
                            'image_url' => Storage::disk('public')->url('images/categories/1/rice.webp'),
                        ],
                        [
                            'name' => 'MINUMAN',
                            'image_url' => null,
                        ],
                    ],
                ],
                'errors' => null,
            ]);
    }

    public function test_returns_active_products_newest_first_without_a_user_token(): void
    {
        $older = $this->product('AIR MINERAL 600 ML', '2026-12-01 00:00:00', 2900, 34200);
        $newer = $this->product('BERAS PULEN 5 KG', '2026-12-10 00:00:00', 74400, 892200);
        $this->product('BERAS PREMIUM 5 KG', '2026-12-15 00:00:00', 82800, 993000, 'Nonaktif');

        $this->signedApi('GET', route('api.products.list'))
            ->assertOk()
            ->assertJsonPath('message', 'Products retrieved.')
            ->assertJsonPath('data.products.0.id', $newer->id)
            ->assertJsonPath('data.products.0.name', 'BERAS PULEN 5 KG')
            ->assertJsonPath('data.products.0.category', 'BERAS & TEPUNG')
            ->assertJsonPath('data.products.0.unit_price', 74400)
            ->assertJsonPath('data.products.0.unit_promo_price', null)
            ->assertJsonPath('data.products.0.bulk_price', 892200)
            ->assertJsonPath('data.products.0.bulk_promo_price', null)
            ->assertJsonPath('data.products.0.bulk_unit', 'DUS')
            ->assertJsonPath('data.products.0.bulk_conversion', 12)
            ->assertJsonPath('data.products.0.reward_points', 3)
            ->assertJsonPath('data.products.1.id', $older->id)
            ->assertJsonPath('data.products.1.reward_points', 0)
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.per_page', 20)
            ->assertJsonMissingPath('data.products.0.member_price');
    }

    public function test_sorts_products_by_name(): void
    {
        $this->product('BERAS PULEN 5 KG', '2026-12-01 00:00:00', 74400, 892200);
        $this->product('AIR MINERAL 600 ML', '2026-12-02 00:00:00', 2900, 34200);

        $this->signedApi('GET', route('api.products.list'), ['sort' => 'name_asc'])
            ->assertOk()
            ->assertJsonPath('data.products.0.name', 'AIR MINERAL 600 ML')
            ->assertJsonPath('data.products.1.name', 'BERAS PULEN 5 KG');

        $this->signedApi('GET', route('api.products.list'), ['sort' => 'name_desc'])
            ->assertOk()
            ->assertJsonPath('data.products.0.name', 'BERAS PULEN 5 KG')
            ->assertJsonPath('data.products.1.name', 'AIR MINERAL 600 ML');
    }

    public function test_sorts_products_by_unit_price(): void
    {
        $this->product('BERAS PULEN 5 KG', '2026-12-01 00:00:00', 74400, 100);
        $this->product('AIR MINERAL 600 ML', '2026-12-02 00:00:00', 2900, 999999);

        $this->signedApi('GET', route('api.products.list'), ['sort' => 'price_asc'])
            ->assertOk()
            ->assertJsonPath('data.products.0.name', 'AIR MINERAL 600 ML')
            ->assertJsonPath('data.products.1.name', 'BERAS PULEN 5 KG');

        $this->signedApi('GET', route('api.products.list'), ['sort' => 'price_desc'])
            ->assertOk()
            ->assertJsonPath('data.products.0.name', 'BERAS PULEN 5 KG')
            ->assertJsonPath('data.products.1.name', 'AIR MINERAL 600 ML');
    }

    public function test_active_unit_promo_is_returned_and_used_for_price_sorting(): void
    {
        $this->travelTo('2026-12-17 04:00:00');
        $discounted = $this->product('BERAS PULEN 5 KG', '2026-12-01 00:00:00', 74400, 100);
        $plain = $this->product('AIR MINERAL 600 ML', '2026-12-02 00:00:00', 2900, 999999);
        GfProductPromoPrice::factory()->create([
            'gf_product_id' => $discounted->id,
            'level' => 1,
            'amount' => 1000,
            'starts_on' => '2026-12-01',
            'ends_on' => '2026-12-31',
        ]);
        GfProductPromoPrice::factory()->create([
            'gf_product_id' => $discounted->id,
            'level' => 2,
            'amount' => 50,
            'starts_on' => '2026-12-20',
            'ends_on' => '2026-12-31',
        ]);

        $this->signedApi('GET', route('api.products.list'), ['sort' => 'price_asc'])
            ->assertOk()
            ->assertJsonPath('data.products.0.id', $discounted->id)
            ->assertJsonPath('data.products.0.unit_price', 74400)
            ->assertJsonPath('data.products.0.unit_promo_price', 1000)
            ->assertJsonPath('data.products.0.bulk_price', 100)
            ->assertJsonPath('data.products.0.bulk_promo_price', null)
            ->assertJsonPath('data.products.0.reward_points', 0)
            ->assertJsonPath('data.products.1.id', $plain->id)
            ->assertJsonPath('data.products.1.unit_promo_price', null);
    }

    public function test_filters_products_by_category(): void
    {
        $drink = $this->product('AIR MINERAL 600 ML', '2026-12-01 00:00:00', 2900, 34200, 'Aktif', 'MINUMAN');
        $this->product('BERAS PULEN 5 KG', '2026-12-02 00:00:00', 74400, 892200);

        $this->signedApi('GET', route('api.products.list'), ['category' => 'MINUMAN'])
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.products.0.id', $drink->id)
            ->assertJsonPath('data.products.0.category', 'MINUMAN');
    }

    public function test_keyword_matches_product_name_or_category(): void
    {
        $drink = $this->product('AIR MINERAL 600 ML', '2026-12-01 00:00:00', 2900, 34200, 'Aktif', 'MINUMAN');
        $rice = $this->product('BERAS PULEN 5 KG', '2026-12-02 00:00:00', 74400, 892200);

        $this->signedApi('GET', route('api.products.list'), ['keyword' => 'pulen'])
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.products.0.id', $rice->id);

        $this->signedApi('GET', route('api.products.list'), ['keyword' => 'minum'])
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.products.0.id', $drink->id);
    }

    public function test_bulk_conversion_is_null_when_the_product_has_no_bulk_unit(): void
    {
        $product = GfProduct::factory()->create([
            'name' => 'AIR MINERAL 600 ML',
            'status' => 'Aktif',
            'base_unit' => 'PCS',
        ]);
        GfProductSalePrice::factory()->create([
            'gf_product_id' => $product->id,
            'level' => 1,
            'unit' => 'PCS',
            'amount' => 2900,
        ]);
        GfProductUnit::factory()->create([
            'gf_product_id' => $product->id,
            'position' => 1,
            'name' => 'PCS',
            'conversion' => 1,
        ]);

        $this->signedApi('GET', route('api.products.list'))
            ->assertOk()
            ->assertJsonPath('data.products.0.id', $product->id)
            ->assertJsonPath('data.products.0.bulk_unit', null)
            ->assertJsonPath('data.products.0.bulk_conversion', null)
            ->assertJsonPath('data.products.0.unit', 'PCS')
            ->assertJsonPath('data.products.0.stock', $product->stock);
    }

    public function test_returns_422_when_sort_is_invalid(): void
    {
        $this->signedApi('GET', route('api.products.list'), ['sort' => 'stock'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sort']);
    }

    public function test_second_page_returns_the_remaining_product(): void
    {
        GfProduct::factory()->count(21)->create(['status' => 'Aktif']);

        $this->signedApi('GET', route('api.products.list'), ['page' => 2])
            ->assertOk()
            ->assertJsonPath('data.current_page', 2)
            ->assertJsonPath('data.per_page', 20)
            ->assertJsonPath('data.total', 21)
            ->assertJsonPath('data.last_page', 2)
            ->assertJsonCount(1, 'data.products');
    }

    private function product(string $name, string $createdAt, int $unitPrice, int $bulkPrice, string $status = 'Aktif', string $groupName = 'BERAS & TEPUNG'): GfProduct
    {
        $product = GfProduct::factory()->create([
            'name' => $name,
            'status' => $status,
            'group_name' => $groupName,
            'base_unit' => 'PCS',
            'created_at' => $createdAt,
        ]);

        GfProductSalePrice::factory()->create([
            'gf_product_id' => $product->id,
            'level' => 1,
            'unit' => 'PCS',
            'amount' => $unitPrice,
        ]);
        GfProductSalePrice::factory()->create([
            'gf_product_id' => $product->id,
            'level' => 2,
            'unit' => 'DUS',
            'amount' => $bulkPrice,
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

        return $product;
    }
}
