<?php

namespace Database\Factories;

use App\Models\ShippingClosedDate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShippingClosedDate>
 */
class ShippingClosedDateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'closed_on' => '2026-12-27',
            'reason' => 'Hari libur',
        ];
    }
}
