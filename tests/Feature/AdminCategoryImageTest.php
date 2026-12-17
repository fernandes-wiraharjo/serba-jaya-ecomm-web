<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\GfCategoryImage;
use App\Models\GfProduct;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Tests\TestCase;

class AdminCategoryImageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_manage_category_images(): void
    {
        Admin::factory()->create();
        $product = GfProduct::factory()->create(['group_id' => 1, 'group_name' => 'BERAS & TEPUNG']);

        $this->get(route('admin.categories.index'))
            ->assertRedirect(route('admin.login'));

        $this->get(route('admin.categories.edit', $product->group_id))
            ->assertRedirect(route('admin.login'));

        $this->put(route('admin.categories.update', $product->group_id), [])
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_sees_gf_groups_including_inactive_products(): void
    {
        $admin = Admin::factory()->create();
        GfProduct::factory()->create(['group_id' => 4, 'group_name' => 'MINUMAN', 'status' => 'Aktif']);
        GfProduct::factory()->count(2)->create(['group_id' => 1, 'group_name' => 'BERAS & TEPUNG', 'status' => 'Aktif']);
        GfProduct::factory()->create(['group_id' => 9, 'group_name' => 'SABUN', 'status' => 'Nonaktif']);
        GfProduct::factory()->create(['group_id' => 0, 'group_name' => '', 'status' => 'Aktif']);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSeeInOrder(['BERAS & TEPUNG', 'MINUMAN', 'SABUN'])
            ->assertSee('Kategori berasal dari grup GF')
            ->assertDontSee('Belum ada kategori.');
    }

    public function test_admin_can_replace_and_remove_a_category_image(): void
    {
        Storage::fake('public');
        $admin = Admin::factory()->create();
        $product = GfProduct::factory()->create(['group_id' => 1, 'group_name' => 'BERAS & TEPUNG']);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.categories.edit', $product->group_id))
            ->assertOk()
            ->assertSee('BERAS & TEPUNG')
            ->assertSee('Gambar');

        $this->actingAs($admin, 'admin')
            ->put(route('admin.categories.update', $product->group_id), [
                'image' => UploadedFile::fake()->image('beras.jpg', 1400, 800),
            ])
            ->assertRedirect(route('admin.categories.edit', $product->group_id))
            ->assertSessionHas('success');

        $image = GfCategoryImage::query()->where('group_id', 1)->first();
        $this->assertInstanceOf(GfCategoryImage::class, $image);
        $this->assertSame('public', $image->image_disk);
        $stored = (new ImageManager(Driver::class))->decodeBinary(Storage::disk('public')->get($image->image_path));
        $this->assertSame(1200, $stored->width());
        $this->assertLessThan(1200, $stored->height());
        $previous = $image->image_path;

        $this->actingAs($admin, 'admin')
            ->put(route('admin.categories.update', $product->group_id), [
                'image' => UploadedFile::fake()->image('replacement.png', 400, 600),
            ])
            ->assertRedirect(route('admin.categories.edit', $product->group_id));

        Storage::disk('public')->assertMissing($previous);
        $image->refresh();
        $this->assertNotSame($previous, $image->image_path);

        $replacement = $image->image_path;
        $this->actingAs($admin, 'admin')
            ->put(route('admin.categories.update', $product->group_id), [
                'remove_image' => '1',
            ])
            ->assertRedirect(route('admin.categories.edit', $product->group_id));

        $image->refresh();
        $this->assertNull($image->image_disk);
        $this->assertNull($image->image_path);
        Storage::disk('public')->assertMissing($replacement);
    }

    public function test_invalid_image_and_unknown_group_are_rejected(): void
    {
        Storage::fake('public');
        $admin = Admin::factory()->create();
        $product = GfProduct::factory()->create(['group_id' => 1, 'group_name' => 'BERAS & TEPUNG']);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.categories.edit', $product->group_id))
            ->put(route('admin.categories.update', $product->group_id), [
                'image' => UploadedFile::fake()->create('notes.txt', 20, 'text/plain'),
            ])
            ->assertRedirect(route('admin.categories.edit', $product->group_id))
            ->assertSessionHasErrors(['image']);

        $this->assertSame(0, GfCategoryImage::query()->count());
        $this->assertSame([], Storage::disk('public')->allFiles());

        $this->actingAs($admin, 'admin')
            ->get(route('admin.categories.edit', 99))
            ->assertNotFound();
    }
}
