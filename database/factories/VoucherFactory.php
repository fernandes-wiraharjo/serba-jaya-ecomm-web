<?php

namespace Database\Factories;

use App\Enums\VoucherApplyTo;
use App\Enums\VoucherValueType;
use App\Models\Voucher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Voucher>
 */
class VoucherFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'SJ'.fake()->unique()->numerify('########'),
            'description' => '<p>Potongan belanja Serba Jaya.</p>',
            'image_disk' => null,
            'image_path' => null,
            'apply_to' => VoucherApplyTo::Cart,
            'value_type' => VoucherValueType::Fixed,
            'value' => 25000,
            'max_amount' => null,
            'min_purchase' => 100000,
            'min_shipping_cost' => null,
            'starts_on' => null,
            'ends_on' => null,
            'usage_limit' => 100,
            'used_count' => 0,
        ];
    }
}
