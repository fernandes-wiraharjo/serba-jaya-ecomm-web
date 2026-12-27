<?php

namespace Database\Factories;

use App\Models\StoreSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StoreSetting>
 */
class StoreSettingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'address' => 'Jl. Ahmad Yani, Pontianak',
            'latitude' => '-0.0263300',
            'longitude' => '109.3425000',
        ];
    }
}
