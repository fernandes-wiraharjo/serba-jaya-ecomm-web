<?php

namespace Database\Factories;

use App\Models\GfCategoryImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GfCategoryImage>
 */
class GfCategoryImageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'group_id' => fake()->unique()->numberBetween(1, 1000),
            'image_disk' => 'public',
            'image_path' => 'images/categories/1/example.webp',
        ];
    }
}
