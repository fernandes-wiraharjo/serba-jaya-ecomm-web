<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Banner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminBannerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_manage_banners(): void
    {
        Admin::factory()->create();
        $banner = Banner::factory()->create();

        $this->get(route('admin.banners.index'))
            ->assertRedirect(route('admin.login'));

        $this->post(route('admin.banners.store'), [])
            ->assertRedirect(route('admin.login'));

        $this->put(route('admin.banners.update', $banner), [])
            ->assertRedirect(route('admin.login'));

        $this->delete(route('admin.banners.destroy', $banner))
            ->assertRedirect(route('admin.login'));

        $this->post(route('admin.banners.reorder'), ['ids' => [$banner->id]])
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_view_the_banner_index(): void
    {
        $admin = Admin::factory()->create();
        Banner::factory()->create(['title' => 'Promo Minggu Ini']);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.banners.index'))
            ->assertOk()
            ->assertSee('Kelola banner toko. Seret baris untuk mengubah urutan tampil.')
            ->assertSee('Promo Minggu Ini')
            ->assertSee('Hapus banner ini?', false)
            ->assertDontSee('onsubmit="return confirm(', false);
    }

    public function test_admin_can_create_a_banner_with_a_resized_image(): void
    {
        Storage::fake('public');
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.banners.store'), $this->payload([
                'image' => UploadedFile::fake()->image('banner.jpg', 1600, 900),
            ]))
            ->assertRedirect(route('admin.banners.index'));

        $banner = Banner::query()->first();
        $this->assertInstanceOf(Banner::class, $banner);
        $this->assertSame('Kebutuhan keluarga, harga bersahabat', $banner->title);
        $this->assertSame('public', $banner->image_disk);
        $this->assertNotNull($banner->image_path);
        $this->assertStringStartsWith('images/banners/'.$banner->id.'/', $banner->image_path);
        Storage::disk('public')->assertExists($banner->image_path);

        $size = getimagesizefromstring((string) Storage::disk('public')->get($banner->image_path));
        $this->assertIsArray($size);
        $this->assertSame(1280, $size[0]);
        $this->assertSame(720, $size[1]);
    }

    public function test_create_requires_an_image_and_a_title(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.banners.create'))
            ->post(route('admin.banners.store'), [])
            ->assertRedirect(route('admin.banners.create'))
            ->assertSessionHasErrors(['title', 'image']);
    }

    public function test_end_date_cannot_be_before_start_date(): void
    {
        Storage::fake('public');
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.banners.create'))
            ->post(route('admin.banners.store'), $this->payload([
                'starts_on' => '2026-12-31',
                'ends_on' => '2026-12-01',
                'image' => UploadedFile::fake()->image('banner.jpg', 1280, 720),
            ]))
            ->assertRedirect(route('admin.banners.create'))
            ->assertSessionHasErrors(['ends_on']);
    }

    public function test_description_drops_links_and_scripts(): void
    {
        Storage::fake('public');
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.banners.store'), $this->payload([
                'description' => '<p>Hemat <strong>hari ini</strong></p><a href="https://example.test">tautan</a><script>alert(1)</script>',
                'image' => UploadedFile::fake()->image('banner.jpg', 1280, 720),
            ]))
            ->assertRedirect(route('admin.banners.index'));

        $this->assertSame(
            '<p>Hemat <strong>hari ini</strong></p>tautan',
            Banner::query()->value('description'),
        );
    }

    public function test_admin_can_update_a_banner_without_replacing_the_image(): void
    {
        Storage::fake('public');
        $admin = Admin::factory()->create();
        $banner = Banner::factory()->create([
            'title' => 'Lama',
            'image_disk' => 'public',
            'image_path' => 'images/banners/1/keep.webp',
        ]);
        Storage::disk('public')->put('images/banners/1/keep.webp', 'keep');

        $this->actingAs($admin, 'admin')
            ->put(route('admin.banners.update', $banner), [
                'title' => 'Baru',
                'description' => '<p>Diperbarui</p>',
                'starts_on' => '',
                'ends_on' => '2026-12-25',
            ])
            ->assertRedirect(route('admin.banners.index'));

        $banner->refresh();
        $this->assertSame('Baru', $banner->title);
        $this->assertSame('images/banners/1/keep.webp', $banner->image_path);
        $this->assertSame('2026-12-25', $banner->ends_on?->toDateString());
        $this->assertNull($banner->starts_on);
    }

    public function test_admin_can_reorder_banners_from_the_list(): void
    {
        $admin = Admin::factory()->create();
        $first = Banner::factory()->create(['title' => 'Satu', 'sort_order' => 1]);
        $second = Banner::factory()->create(['title' => 'Dua', 'sort_order' => 2]);
        $third = Banner::factory()->create(['title' => 'Tiga', 'sort_order' => 3]);

        $this->actingAs($admin, 'admin')
            ->postJson(route('admin.banners.reorder'), [
                'ids' => [$third->id, $first->id, $second->id],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame(1, $third->fresh()->sort_order);
        $this->assertSame(2, $first->fresh()->sort_order);
        $this->assertSame(3, $second->fresh()->sort_order);
    }

    public function test_reorder_rejects_an_incomplete_id_list(): void
    {
        $admin = Admin::factory()->create();
        $first = Banner::factory()->create(['sort_order' => 1]);
        Banner::factory()->create(['sort_order' => 2]);

        $this->actingAs($admin, 'admin')
            ->postJson(route('admin.banners.reorder'), [
                'ids' => [$first->id],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['ids']);
    }

    public function test_admin_can_delete_a_banner_and_its_image(): void
    {
        Storage::fake('public');
        $admin = Admin::factory()->create();
        $banner = Banner::factory()->create([
            'image_disk' => 'public',
            'image_path' => 'images/banners/9/gone.webp',
        ]);
        Storage::disk('public')->put('images/banners/9/gone.webp', 'gone');

        $this->actingAs($admin, 'admin')
            ->delete(route('admin.banners.destroy', $banner))
            ->assertRedirect(route('admin.banners.index'));

        $this->assertDatabaseMissing('banners', ['id' => $banner->id]);
        Storage::disk('public')->assertMissing('images/banners/9/gone.webp');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Kebutuhan keluarga, harga bersahabat',
            'description' => '<p>Temukan produk bertanda promo.</p>',
            'starts_on' => '',
            'ends_on' => '2026-12-25',
        ], $overrides);
    }
}
