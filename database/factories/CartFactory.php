<?php

namespace Database\Factories;

use App\Models\Cart;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cart>
 */
class CartFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'coupon_code' => null,
            'reward_points' => 0,
            'fulfillment' => null,
            'address_id' => null,
            'shipping_method' => null,
            'scheduled_on' => null,
            'shipping_slot_starts_at' => null,
        ];
    }
}
