<?php

namespace Database\Factories;

use App\Models\ShippingRate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShippingRate>
 */
class ShippingRateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'min_km' => '0.00',
            'max_km' => '5.00',
            'priority_price' => 15000,
            'scheduled_price' => 10000,
        ];
    }
}
