<?php

namespace Database\Factories;

use App\Models\ShippingSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShippingSetting>
 */
class ShippingSettingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'delivery_starts_at' => '08:00:00',
            'delivery_ends_at' => '21:00:00',
            'slot_capacity' => 5,
        ];
    }
}
