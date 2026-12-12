<?php

namespace Database\Factories;

use App\Models\GfProduct;
use App\Models\GfProductUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GfProductUnit>
 */
class GfProductUnitFactory extends Factory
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
            'position' => 1,
            'gf_unit_id' => 1,
            'name' => 'PCS',
            'conversion' => 1,
        ];
    }
}
