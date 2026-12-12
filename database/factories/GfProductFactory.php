<?php

namespace Database\Factories;

use App\Models\GfProduct;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GfProduct>
 */
class GfProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('SMB####'),
            'name' => 'BERAS PULEN 5 KG',
            'group_id' => 1,
            'group_name' => 'BERAS & TEPUNG',
            'base_unit' => 'PCS',
            'stock' => 415,
            'status' => 'Aktif',
        ];
    }
}
