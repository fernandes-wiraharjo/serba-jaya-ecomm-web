<?php

namespace Database\Factories;

use App\Models\GfProduct;
use App\Models\GfProductPromoPrice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GfProductPromoPrice>
 */
class GfProductPromoPriceFactory extends Factory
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
            'level' => 1,
            'amount' => 65000,
            'starts_on' => null,
            'ends_on' => null,
        ];
    }
}
