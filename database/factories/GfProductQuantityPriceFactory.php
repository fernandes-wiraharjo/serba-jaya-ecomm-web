<?php

namespace Database\Factories;

use App\Models\GfProduct;
use App\Models\GfProductQuantityPrice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GfProductQuantityPrice>
 */
class GfProductQuantityPriceFactory extends Factory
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
            'min_quantity' => 1,
            'max_quantity' => 4,
            'amount' => 68900,
        ];
    }
}
