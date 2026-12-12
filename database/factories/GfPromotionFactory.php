<?php

namespace Database\Factories;

use App\Models\GfProduct;
use App\Models\GfPromotion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GfPromotion>
 */
class GfPromotionFactory extends Factory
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
            'starts_on' => '2026-11-23',
            'ends_on' => '2026-12-31',
            'gf_unit_id' => 0,
            'note' => 'PROMOSI AKHIR TAHUN',
            'discount_percent_1' => 2,
            'discount_percent_2' => 0,
            'discount_percent_3' => 0,
            'discount_amount' => 0,
        ];
    }
}
