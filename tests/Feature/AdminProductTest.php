<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\GfProduct;
use App\Models\GfProductSalePrice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Number;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdminProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_view_products(): void
    {
        Admin::factory()->create();

        $this->get(route('admin.products.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_sees_an_empty_product_list(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Produk')
            ->assertSee('Stok dan harga jual berasal dari GF. Harga satuan memakai tingkat 1, harga grosir memakai tingkat 2.')
            ->assertSee('Belum ada produk.');
    }

    public function test_admin_sees_gf_product_stock_and_sell_price(): void
    {
        $admin = Admin::factory()->create();
        $priced = GfProduct::factory()->create([
            'code' => 'SMB0001',
            'name' => 'BERAS PULEN 5 KG',
            'group_name' => 'BERAS & TEPUNG',
            'base_unit' => 'PCS',
            'stock' => 415,
            'status' => 'Aktif',
        ]);
        GfProductSalePrice::factory()->create([
            'gf_product_id' => $priced->id,
            'level' => 1,
            'unit' => 'PCS',
            'amount' => 74400,
        ]);
        GfProductSalePrice::factory()->create([
            'gf_product_id' => $priced->id,
            'level' => 2,
            'unit' => 'DUS',
            'amount' => 892200,
        ]);
        GfProductSalePrice::factory()->create([
            'gf_product_id' => $priced->id,
            'level' => 3,
            'unit' => 'PCS',
            'amount' => 70000,
        ]);
        GfProduct::factory()->create([
            'code' => 'SMB0002',
            'name' => 'BERAS PREMIUM 5 KG',
            'group_name' => 'BERAS & TEPUNG',
            'base_unit' => 'PCS',
            'stock' => 0,
            'status' => 'Nonaktif',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Kode')
            ->assertSee('SMB0001')
            ->assertSee('BERAS PULEN 5 KG')
            ->assertSee('Kategori')
            ->assertSee('BERAS & TEPUNG')
            ->assertSee('Stok')
            ->assertSee('PCS')
            ->assertSee('415')
            ->assertSee('Aktif')
            ->assertSee('bg-emerald-100', false)
            ->assertSee('Harga satuan')
            ->assertSee('Harga grosir')
            ->assertSee('Rp '.Number::format(74400, locale: 'id'), false)
            ->assertSee('Rp '.Number::format(892200, locale: 'id'), false)
            ->assertDontSee('Rp '.Number::format(70000, locale: 'id'), false)
            ->assertSee('DUS')
            ->assertSee('SMB0002')
            ->assertSee('BERAS PREMIUM 5 KG')
            ->assertSee('Nonaktif')
            ->assertSee('bg-red-50', false)
            ->assertSee('Ubah')
            ->assertSee('images/product-placeholder.svg', false)
            ->assertSee('—');
    }

    public function test_product_list_pages_use_labeled_page_links(): void
    {
        $admin = Admin::factory()->create();
        GfProduct::factory()->count(21)->create();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('sm:flex', false)
            ->assertSee('Menampilkan', false)
            ->assertSee('font-medium">20', false)
            ->assertSee('font-medium">21', false)
            ->assertSee('hasil', false)
            ->assertSee('Sebelumnya')
            ->assertSee('Berikutnya');
    }

    #[TestWith(['pulen', 'BERAS PULEN 5 KG', 'SABUN CUCI PIRING'])]
    #[TestWith(['SMB0099', 'SABUN CUCI PIRING', 'BERAS PULEN 5 KG'])]
    #[TestWith(['sembako', 'GULA PASIR 1 KG', 'BERAS PULEN 5 KG'])]
    public function test_search_shows_a_product_matching_code_name_or_group(string $term, string $visible, string $hidden): void
    {
        $admin = Admin::factory()->create();
        GfProduct::factory()->create([
            'code' => 'SMB0001',
            'name' => 'BERAS PULEN 5 KG',
            'group_name' => 'BERAS & TEPUNG',
        ]);
        GfProduct::factory()->create([
            'code' => 'SMB0099',
            'name' => 'SABUN CUCI PIRING',
            'group_name' => 'KEBUTUHAN RUMAH',
        ]);
        GfProduct::factory()->create([
            'code' => 'SMB0200',
            'name' => 'GULA PASIR 1 KG',
            'group_name' => 'SEMBAKO',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.products.index', ['q' => $term]))
            ->assertOk()
            ->assertSee($visible)
            ->assertDontSee($hidden);
    }

    public function test_search_with_no_matches_says_nothing_was_found(): void
    {
        $admin = Admin::factory()->create();
        GfProduct::factory()->create(['name' => 'BERAS PULEN 5 KG']);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.products.index', ['q' => 'tidakada']))
            ->assertOk()
            ->assertSee('Tidak ada produk yang cocok dengan pencarian.')
            ->assertDontSee('BERAS PULEN 5 KG');
    }

    public function test_search_keeps_the_term_on_the_next_page(): void
    {
        $admin = Admin::factory()->create();
        GfProduct::factory()->count(21)->create(['name' => 'CARI PRODUK']);
        GfProduct::factory()->create([
            'code' => 'ZZZ9999',
            'name' => 'LAIN PRODUK',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.products.index', ['q' => 'CARI']))
            ->assertOk()
            ->assertSee('CARI PRODUK')
            ->assertDontSee('LAIN PRODUK')
            ->assertSee('q=CARI&amp;page=2', false)
            ->assertSee('Berikutnya');
    }
}
