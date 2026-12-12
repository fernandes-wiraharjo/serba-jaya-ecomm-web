<?php

namespace Database\Factories;

use App\Models\Referral;
use App\Models\ReferralCommission;
use App\Models\ReferralCommissionHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReferralCommissionHistory>
 */
class ReferralCommissionHistoryFactory extends Factory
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
            'referral_id' => Referral::factory(),
            'referred_user_id' => User::factory(),
            'transaction_id' => null,
            'sale_amount' => 100000,
            'commission_amount' => 1000,
        ];
    }
}
