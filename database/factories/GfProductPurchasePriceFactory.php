<?php

namespace Database\Factories;

use App\Models\GfProduct;
use App\Models\GfProductPurchasePrice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GfProductPurchasePrice>
 */
class GfProductPurchasePriceFactory extends Factory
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
            'gf_unit_id' => 1,
            'unit' => 'PCS',
            'per' => 1,
            'currency' => 1,
            'amount' => 62000,
        ];
    }
}
