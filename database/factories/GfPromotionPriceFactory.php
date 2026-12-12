<?php

namespace Database\Factories;

use App\Models\GfPromotion;
use App\Models\GfPromotionPrice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GfPromotionPrice>
 */
class GfPromotionPriceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'gf_promotion_id' => GfPromotion::factory(),
            'level' => 1,
            'special_price' => 0,
            'discount_percent_1' => 0,
            'discount_percent_2' => 0,
            'discount_percent_3' => 0,
        ];
    }
}
