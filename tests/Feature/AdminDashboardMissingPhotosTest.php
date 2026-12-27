<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\GfCategoryImage;
use App\Models\GfProduct;
use App\Models\GfProductDetail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardMissingPhotosTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_counts_products_and_categories_without_photos_and_links_to_their_lists(): void
    {
        $admin = Admin::factory()->create();
        GfProduct::factory()->create([
            'code' => 'SMB0002',
            'name' => 'MINYAK GORENG 1 L',
            'group_id' => 2,
            'group_name' => 'MINYAK & GULA',
            'status' => 'Nonaktif',
        ]);
        $alsoMissing = GfProduct::factory()->create([
            'code' => 'SMB0001',
            'name' => 'BERAS PULEN 5 KG',
            'group_id' => 1,
            'group_name' => 'BERAS & TEPUNG',
        ]);
        GfProductDetail::factory()->create([
            'gf_product_id' => $alsoMissing->id,
            'image_disk' => null,
            'image_path' => null,
        ]);
        $photographed = GfProduct::factory()->create([
            'code' => 'SMB0003',
            'name' => 'AIR MINERAL 600 ML',
            'group_id' => 4,
            'group_name' => 'MINUMAN',
        ]);
        GfProductDetail::factory()->create([
            'gf_product_id' => $photographed->id,
            'image_disk' => 'public',
            'image_path' => 'images/products/3/photo.webp',
        ]);
        GfProduct::factory()->create([
            'code' => 'SMB0004',
            'name' => 'TANPA GRUP',
            'group_id' => 0,
            'group_name' => '',
        ]);
        GfCategoryImage::factory()->create([
            'group_id' => 4,
            'image_disk' => 'public',
            'image_path' => 'images/categories/4/drink.webp',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeInOrder([
                'Foto produk',
                '3',
                'Foto kategori',
                '2',
            ])
            ->assertSee(route('admin.products.index'), false)
            ->assertSee(route('admin.categories.index'), false);
    }

    public function test_dashboard_shows_zero_photo_tasks_when_every_photo_is_present(): void
    {
        $admin = Admin::factory()->create();
        $product = GfProduct::factory()->create([
            'group_id' => 1,
            'group_name' => 'BERAS & TEPUNG',
        ]);
        GfProductDetail::factory()->create([
            'gf_product_id' => $product->id,
            'image_disk' => 'public',
            'image_path' => 'images/products/1/photo.webp',
        ]);
        GfCategoryImage::factory()->create([
            'group_id' => 1,
            'image_disk' => 'public',
            'image_path' => 'images/categories/1/rice.webp',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeInOrder([
                'Foto produk',
                '0',
                'Foto kategori',
                '0',
            ])
            ->assertSee(route('admin.products.index'), false)
            ->assertSee(route('admin.categories.index'), false);
    }
}
