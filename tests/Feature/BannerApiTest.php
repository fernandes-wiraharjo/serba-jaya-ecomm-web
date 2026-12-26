<?php

namespace Tests\Feature;

use App\Models\Banner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BannerApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_banner_list_requires_a_valid_signature(): void
    {
        $this->getJson(route('api.banners.index'))
            ->assertUnauthorized()
            ->assertJsonPath('message', 'The X-Client-ID header is required.');
    }

    public function test_banner_list_returns_active_banners_in_admin_order(): void
    {
        $this->travelTo('2026-12-26 10:00:00');

        Banner::factory()->create([
            'title' => 'Nanti',
            'starts_on' => '2026-12-27',
            'sort_order' => 1,
        ]);
        $second = Banner::factory()->create([
            'title' => 'Kedua',
            'image_disk' => 'public',
            'image_path' => 'images/banners/2/second.webp',
            'starts_on' => '2026-12-01',
            'ends_on' => '2026-12-31',
            'sort_order' => 3,
        ]);
        $first = Banner::factory()->create([
            'title' => 'Pertama',
            'starts_on' => null,
            'ends_on' => null,
            'sort_order' => 2,
        ]);
        Banner::factory()->create([
            'title' => 'Selesai',
            'ends_on' => '2026-12-25',
            'sort_order' => 4,
        ]);

        $this->signedApi('GET', route('api.banners.index'))
            ->assertOk()
            ->assertJsonPath('message', 'Banners retrieved.')
            ->assertJsonPath('data.banners.0.id', $first->id)
            ->assertJsonPath('data.banners.0.title', 'Pertama')
            ->assertJsonPath('data.banners.0.image_url', null)
            ->assertJsonPath('data.banners.1.id', $second->id)
            ->assertJsonPath('data.banners.1.image_url', Storage::disk('public')->url('images/banners/2/second.webp'))
            ->assertJsonPath('data.banners.1.ends_on', '2026-12-31')
            ->assertJsonCount(2, 'data.banners');
    }

    public function test_banner_show_returns_the_visible_banner(): void
    {
        $this->travelTo('2026-12-26 10:00:00');
        $banner = Banner::factory()->create([
            'title' => 'Kebutuhan keluarga, harga bersahabat',
            'description' => '<p>Temukan produk bertanda promo.</p>',
            'ends_on' => '2026-12-26',
            'sort_order' => 1,
        ]);

        $this->signedApi('POST', route('api.banners.show'), ['id' => $banner->id])
            ->assertOk()
            ->assertJsonPath('message', 'Banner retrieved.')
            ->assertJsonPath('data.id', $banner->id)
            ->assertJsonPath('data.title', 'Kebutuhan keluarga, harga bersahabat')
            ->assertJsonPath('data.description', '<p>Temukan produk bertanda promo.</p>')
            ->assertJsonPath('data.ends_on', '2026-12-26');
    }

    public function test_banner_show_returns_404_when_the_banner_is_outside_its_dates(): void
    {
        $this->travelTo('2026-12-26 10:00:00');
        $banner = Banner::factory()->create([
            'ends_on' => '2026-12-25',
        ]);

        $this->signedApi('POST', route('api.banners.show'), ['id' => $banner->id])
            ->assertNotFound();
    }

    public function test_banner_show_returns_422_when_the_id_is_missing(): void
    {
        $this->signedApi('POST', route('api.banners.show'), [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.id.0', 'The banner is required.');
    }
}
