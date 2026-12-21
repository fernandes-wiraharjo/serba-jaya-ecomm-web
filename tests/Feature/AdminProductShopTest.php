<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\GfProduct;
use App\Models\GfProductDetail;
use App\Models\GfProductPromoPrice;
use App\Models\GfProductQuantityPrice;
use App\Models\GfProductSalePrice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Tests\TestCase;

class AdminProductShopTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_edit_product_shop_details(): void
    {
        Admin::factory()->create();
        $product = GfProduct::factory()->create();

        $this->get(route('admin.products.edit', $product))
            ->assertRedirect(route('admin.login'));

        $this->put(route('admin.products.update', $product), [
            'description' => 'Should not save.',
        ])->assertRedirect(route('admin.login'));

        $this->assertDatabaseMissing('gf_product_details', [
            'description' => 'Should not save.',
        ]);
    }

    public function test_admin_can_save_shop_details_without_changing_gf_stock(): void
    {
        Storage::fake('public');
        $admin = Admin::factory()->create();
        $product = GfProduct::factory()->create([
            'code' => 'SMB0001',
            'name' => 'BERAS PULEN 5 KG',
            'stock' => 415,
        ]);
        GfProductSalePrice::factory()->create([
            'gf_product_id' => $product->id,
            'level' => 1,
            'amount' => 74400,
            'unit' => 'PCS',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('SMB0001')
            ->assertSee('Deskripsi')
            ->assertSee('Kategori')
            ->assertDontSee('Jenis')
            ->assertSee('Harga satuan')
            ->assertSee('Harga grosir')
            ->assertSee('3 poin', false)
            ->assertSee('tiap Rp 20.000 harga satuan')
            ->assertDontSee('name="reward_points"', false)
            ->assertDontSee('Harga member')
            ->assertDontSee('Harga kuantitas');

        $this->actingAs($admin, 'admin')
            ->put(route('admin.products.update', $product), [
                'description' => 'Beras premium untuk kebutuhan keluarga sehari-hari.',
                'category' => 'Makanan',
                'kind' => 'Beras',
                'weight' => '5 kg',
                'member_price' => 68500,
                'reward_points' => 3,
                'image' => UploadedFile::fake()->image('beras.jpg', 1400, 800),
                'quantity_prices' => [
                    ['min_quantity' => 1, 'max_quantity' => 4, 'amount' => 68900],
                ],
            ])
            ->assertRedirect(route('admin.products.edit', $product))
            ->assertSessionHas('success');

        $product->refresh();
        $this->assertSame(415, $product->stock);
        $this->assertSame('BERAS PULEN 5 KG', $product->name);

        $detail = $product->detail;
        $this->assertInstanceOf(GfProductDetail::class, $detail);
        $this->assertSame('Beras premium untuk kebutuhan keluarga sehari-hari.', $detail->description);
        $this->assertNull($detail->category);
        $this->assertNull($detail->kind);
        $this->assertSame('5 kg', $detail->weight);
        $this->assertNull($detail->member_price);
        $this->assertSame(0, $detail->reward_points);
        $this->assertSame('public', $detail->image_disk);
        $this->assertNotNull($detail->image_path);

        $files = Storage::disk('public')->allFiles('images/products/'.$product->id);
        $this->assertCount(1, $files);
        $stored = (new ImageManager(Driver::class))->decodeBinary(Storage::disk('public')->get($files[0]));
        $this->assertSame(1200, $stored->width());
        $this->assertLessThan(1200, $stored->height());

        $this->assertSame(0, $product->quantityPrices()->count());

        $this->actingAs($admin, 'admin')
            ->put(route('admin.products.update', $product), [
                'description' => 'Beras premium untuk kebutuhan keluarga sehari-hari.',
                'category' => 'Makanan',
                'kind' => 'Beras',
                'weight' => '5 kg',
                'reward_points' => 3,
            ])
            ->assertRedirect(route('admin.products.edit', $product));

        $this->assertSame(0, $product->quantityPrices()->count());
        Storage::disk('public')->assertExists($files[0]);
    }

    public function test_promo_prices_apply_separately_and_can_be_cleared(): void
    {
        $this->travelTo('2026-12-17 04:00:00');
        $admin = Admin::factory()->create();
        $product = GfProduct::factory()->create([
            'code' => 'SMB0001',
            'name' => 'BERAS PULEN 5 KG',
        ]);
        GfProductSalePrice::factory()->create([
            'gf_product_id' => $product->id,
            'level' => 1,
            'amount' => 74400,
            'unit' => 'PCS',
        ]);
        GfProductSalePrice::factory()->create([
            'gf_product_id' => $product->id,
            'level' => 2,
            'amount' => 892200,
            'unit' => 'DUS',
        ]);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.products.update', $product), [
                'reward_points' => 0,
                'promos' => [
                    1 => ['amount' => 65000, 'starts_on' => '', 'ends_on' => ''],
                    2 => ['amount' => 800000, 'starts_on' => '2026-12-01', 'ends_on' => '2026-12-31'],
                ],
            ])
            ->assertRedirect(route('admin.products.edit', $product))
            ->assertSessionHas('success');

        $unitPromo = $product->promoPrices()->where('level', 1)->first();
        $bulkPromo = $product->promoPrices()->where('level', 2)->first();
        $this->assertInstanceOf(GfProductPromoPrice::class, $unitPromo);
        $this->assertSame(65000, $unitPromo->amount);
        $this->assertNull($unitPromo->starts_on);
        $this->assertNull($unitPromo->ends_on);
        $this->assertInstanceOf(GfProductPromoPrice::class, $bulkPromo);
        $this->assertSame(800000, $bulkPromo->amount);
        $this->assertSame('2026-12-01', $bulkPromo->starts_on?->toDateString());
        $this->assertSame('2026-12-31', $bulkPromo->ends_on?->toDateString());

        $this->travelTo('2026-11-15 04:00:00');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('line-through', false)
            ->assertSee('Rp '.Number::format(65000, locale: 'id'), false)
            ->assertDontSee('Rp '.Number::format(800000, locale: 'id'), false);

        $this->travelTo('2026-12-17 04:00:00');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Rp '.Number::format(800000, locale: 'id'), false)
            ->assertSee('Rp '.Number::format(74400, locale: 'id'), false);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.products.edit', $product))
            ->put(route('admin.products.update', $product), [
                'reward_points' => 0,
                'promos' => [
                    1 => ['amount' => 65000, 'starts_on' => '2026-12-01', 'ends_on' => ''],
                    2 => ['amount' => 800000, 'starts_on' => '2026-12-31', 'ends_on' => '2026-12-01'],
                ],
            ])
            ->assertRedirect(route('admin.products.edit', $product))
            ->assertSessionHasErrors([
                'promos.1.ends_on' => 'Isi tanggal mulai dan selesai, atau kosongkan keduanya agar promo berlaku sampai dikembalikan.',
                'promos.2.ends_on' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            ]);

        $this->assertSame(2, $product->promoPrices()->count());

        $this->actingAs($admin, 'admin')
            ->put(route('admin.products.update', $product), [
                'reward_points' => 0,
                'promos' => [
                    1 => ['amount' => '', 'starts_on' => '', 'ends_on' => ''],
                    2 => ['amount' => 800000, 'starts_on' => '2026-12-01', 'ends_on' => '2026-12-31'],
                ],
            ])
            ->assertRedirect(route('admin.products.edit', $product))
            ->assertSessionHas('success');

        $this->assertSame(0, $product->promoPrices()->where('level', 1)->count());
        $this->assertSame(800000, $product->promoPrices()->where('level', 2)->first()?->amount);
    }

    public function test_replacing_or_removing_the_image_deletes_the_previous_file(): void
    {
        Storage::fake('public');
        $admin = Admin::factory()->create();
        $product = GfProduct::factory()->create();
        $detail = GfProductDetail::factory()->create([
            'gf_product_id' => $product->id,
            'image_disk' => 'public',
            'image_path' => 'images/products/'.$product->id.'/old.webp',
        ]);
        Storage::disk('public')->put($detail->image_path, 'old');

        $this->actingAs($admin, 'admin')
            ->put(route('admin.products.update', $product), [
                'reward_points' => 0,
                'image' => UploadedFile::fake()->image('replacement.png', 400, 600),
            ])
            ->assertRedirect(route('admin.products.edit', $product));

        Storage::disk('public')->assertMissing('images/products/'.$product->id.'/old.webp');
        $detail->refresh();
        $this->assertNotSame('images/products/'.$product->id.'/old.webp', $detail->image_path);
        $this->assertSame('Beras premium untuk kebutuhan keluarga sehari-hari.', $detail->description);
        $replacement = $detail->image_path;

        $this->actingAs($admin, 'admin')
            ->put(route('admin.products.update', $product), [
                'reward_points' => 0,
                'remove_image' => '1',
            ])
            ->assertRedirect(route('admin.products.edit', $product));

        $detail->refresh();
        $this->assertNull($detail->image_disk);
        $this->assertNull($detail->image_path);
        Storage::disk('public')->assertMissing($replacement);
    }

    public function test_invalid_shop_details_are_rejected(): void
    {
        Storage::fake('public');
        $admin = Admin::factory()->create();
        $product = GfProduct::factory()->create(['stock' => 415]);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.products.edit', $product))
            ->put(route('admin.products.update', $product), [
                'reward_points' => 0,
                'image' => UploadedFile::fake()->create('notes.txt', 20, 'text/plain'),
                'member_price' => 68500,
                'quantity_prices' => [
                    ['min_quantity' => 1, 'max_quantity' => 4, 'amount' => 1000],
                ],
            ])
            ->assertRedirect(route('admin.products.edit', $product))
            ->assertSessionHasErrors([
                'image',
            ]);

        $this->assertSame(415, $product->fresh()->stock);
        $this->assertSame(0, GfProductDetail::query()->count());
        $this->assertSame(0, GfProductQuantityPrice::query()->count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_description_keeps_bullet_and_numbered_lists(): void
    {
        $admin = Admin::factory()->create();
        $product = GfProduct::factory()->create();

        $this->actingAs($admin, 'admin')
            ->put(route('admin.products.update', $product), [
                'description' => '<ul><li>Pulen</li></ul><ol><li>Premium</li></ol>',
            ])
            ->assertRedirect(route('admin.products.edit', $product));

        $this->assertSame(
            '<ul><li>Pulen</li></ul><ol><li>Premium</li></ol>',
            $product->detail()->value('description'),
        );
    }

    public function test_description_keeps_headings_and_drops_links_images_and_scripts(): void
    {
        $admin = Admin::factory()->create();
        $product = GfProduct::factory()->create();

        $this->actingAs($admin, 'admin')
            ->put(route('admin.products.update', $product), [
                'description' => '<h2 onclick="alert(1)">Beras</h2><p>Premium <strong>5 kg</strong></p><a href="https://example.test">tautan</a><img src="x"><iframe src="https://example.test"></iframe><script>alert(1)</script>',
            ])
            ->assertRedirect(route('admin.products.edit', $product));

        $this->assertSame(
            '<h2>Beras</h2><p>Premium <strong>5 kg</strong></p>tautan',
            $product->detail()->value('description'),
        );

        $this->actingAs($admin, 'admin')
            ->put(route('admin.products.update', $product), [
                'description' => '<p><br></p>',
            ])
            ->assertRedirect(route('admin.products.edit', $product));

        $this->assertNull($product->detail()->value('description'));
    }
}
