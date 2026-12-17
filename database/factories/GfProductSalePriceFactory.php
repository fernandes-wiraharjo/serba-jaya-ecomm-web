<?php

namespace Database\Factories;

use App\Models\GfProduct;
use App\Models\GfProductSalePrice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GfProductSalePrice>
 */
class GfProductSalePriceFactory extends Factory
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
            'gf_unit_id' => 1,
            'unit' => 'PCS',
            'per' => 1,
            'currency' => 1,
            'amount' => 74400,
        ];
    }
}
