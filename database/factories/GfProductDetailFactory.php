<?php

namespace Database\Factories;

use App\Models\GfProduct;
use App\Models\GfProductDetail;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GfProductDetail>
 */
class GfProductDetailFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'gf_product_id' => GfProduct::factory(),
            'description' => 'Beras premium untuk kebutuhan keluarga sehari-hari.',
            'category' => 'Makanan',
            'kind' => 'Beras',
            'weight' => '5 kg',
            'member_price' => 68500,
            'reward_points' => 3,
            'image_disk' => null,
            'image_path' => null,
        ];
    }
}
