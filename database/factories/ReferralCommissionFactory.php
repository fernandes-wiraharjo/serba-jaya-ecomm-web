<?php

namespace Database\Factories;

use App\Models\ReferralCommission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReferralCommission>
 */
class ReferralCommissionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->marketing(),
            'balance' => 1100,
            'total_earned' => 1500,
            'total_payouts' => 400,
        ];
    }
}
