<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\GfProduct;
use App\Models\GfProductDetail;
use App\Models\GfProductQuantityPrice;
use App\Models\GfProductSalePrice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
            ->assertSee('Description')
            ->assertSee('Member price')
            ->assertSee('Quantity prices')
            ->assertSee('Level 1');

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
                    ['min_quantity' => 5, 'max_quantity' => 9, 'amount' => 67500],
                    ['min_quantity' => 10, 'max_quantity' => '', 'amount' => 66000],
                    ['min_quantity' => '', 'max_quantity' => '', 'amount' => ''],
                    ['min_quantity' => '', 'max_quantity' => '', 'amount' => ''],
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
        $this->assertSame('Makanan', $detail->category);
        $this->assertSame('Beras', $detail->kind);
        $this->assertSame('5 kg', $detail->weight);
        $this->assertSame(68500, $detail->member_price);
        $this->assertSame(3, $detail->reward_points);
        $this->assertSame('public', $detail->image_disk);
        $this->assertNotNull($detail->image_path);

        $files = Storage::disk('public')->allFiles('product-images/'.$product->id);
        $this->assertCount(1, $files);
        $stored = (new ImageManager(Driver::class))->decodeBinary(Storage::disk('public')->get($files[0]));
        $this->assertSame(1200, $stored->width());
        $this->assertLessThan(1200, $stored->height());

        $this->assertSame(3, $product->quantityPrices()->count());
        $openEnded = GfProductQuantityPrice::query()->where('gf_product_id', $product->id)->where('min_quantity', 10)->first();
        $this->assertNotNull($openEnded);
        $this->assertNull($openEnded->max_quantity);
        $this->assertSame(66000, $openEnded->amount);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.products.update', $product), [
                'description' => 'Beras premium untuk kebutuhan keluarga sehari-hari.',
                'category' => 'Makanan',
                'kind' => 'Beras',
                'weight' => '5 kg',
                'member_price' => 68500,
                'reward_points' => 3,
                'quantity_prices' => [
                    ['min_quantity' => 1, 'max_quantity' => 4, 'amount' => 68000],
                ],
            ])
            ->assertRedirect(route('admin.products.edit', $product));

        $this->assertSame(1, $product->quantityPrices()->count());
        $this->assertSame(68000, $product->quantityPrices()->first()?->amount);
        Storage::disk('public')->assertExists($files[0]);
    }

    public function test_replacing_or_removing_the_image_deletes_the_previous_file(): void
    {
        Storage::fake('public');
        $admin = Admin::factory()->create();
        $product = GfProduct::factory()->create();
        $detail = GfProductDetail::factory()->create([
            'gf_product_id' => $product->id,
            'image_disk' => 'public',
            'image_path' => 'product-images/'.$product->id.'/old.webp',
        ]);
        Storage::disk('public')->put($detail->image_path, 'old');

        $this->actingAs($admin, 'admin')
            ->put(route('admin.products.update', $product), [
                'reward_points' => 0,
                'image' => UploadedFile::fake()->image('replacement.png', 400, 600),
            ])
            ->assertRedirect(route('admin.products.edit', $product));

        Storage::disk('public')->assertMissing('product-images/'.$product->id.'/old.webp');
        $detail->refresh();
        $this->assertNotSame('product-images/'.$product->id.'/old.webp', $detail->image_path);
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
                'quantity_prices' => [
                    ['min_quantity' => 1, 'max_quantity' => '', 'amount' => ''],
                    ['min_quantity' => 1, 'max_quantity' => 4, 'amount' => 1000],
                    ['min_quantity' => 3, 'max_quantity' => 6, 'amount' => 900],
                ],
            ])
            ->assertRedirect(route('admin.products.edit', $product))
            ->assertSessionHasErrors([
                'image',
                'quantity_prices.0.amount',
                'quantity_prices.2.min_quantity',
            ]);

        $this->assertSame(415, $product->fresh()->stock);
        $this->assertSame(0, GfProductDetail::query()->count());
        $this->assertSame(0, GfProductQuantityPrice::query()->count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }
}
