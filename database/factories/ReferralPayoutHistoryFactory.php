<?php

namespace Database\Factories;

use App\Models\ReferralCommission;
use App\Models\ReferralPayoutHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReferralPayoutHistory>
 */
class ReferralPayoutHistoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'referral_commission_id' => ReferralCommission::factory(),
            'amount' => 400,
            'paid_at' => now(),
        ];
    }
}
