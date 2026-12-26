<?php

namespace Database\Factories;

use App\Models\Banner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Banner>
 */
class BannerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => 'Kebutuhan keluarga, harga bersahabat',
            'description' => '<p>Temukan produk bertanda promo.</p><p>Syarat promo</p><ul><li>Berlaku pada produk bertanda promo.</li></ul>',
            'image_disk' => null,
            'image_path' => null,
            'starts_on' => null,
            'ends_on' => null,
            'sort_order' => 0,
        ];
    }
}
