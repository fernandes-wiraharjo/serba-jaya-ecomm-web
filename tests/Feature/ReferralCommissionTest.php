<?php

namespace Tests\Feature;

use App\Models\Referral;
use App\Models\ReferralCommission;
use App\Models\ReferralCommissionHistory;
use App\Models\ReferralPayoutHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReferralCommissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_commission_show_returns_401_when_the_user_is_not_signed_in(): void
    {
        $this->signedApi('GET', '/api/user/referral/commission')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated.');
    }

    public function test_commission_show_returns_403_for_a_reguler_user(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->signedApi('GET', '/api/user/referral/commission')
            ->assertForbidden()
            ->assertJsonPath('message', 'Only marketing users can access this.');
    }

    public function test_commission_show_returns_zero_when_a_marketing_user_has_no_balance(): void
    {
        Sanctum::actingAs(User::factory()->marketing()->create());

        $this->signedApi('GET', '/api/user/referral/commission')
            ->assertOk()
            ->assertJsonPath('message', 'Referral commission retrieved.')
            ->assertJsonPath('data.balance', 0)
            ->assertJsonPath('data.total_earned', 0)
            ->assertJsonPath('data.total_payouts', 0)
            ->assertJsonPath('data.history', [])
            ->assertJsonPath('data.payout_history', []);
    }

    public function test_commission_show_returns_the_marketing_users_balance_and_sales_history(): void
    {
        $marketer = User::factory()->marketing()->create();
        $buyer = User::factory()->create(['name' => 'Buyer']);
        $other = User::factory()->marketing()->create();
        $referral = Referral::factory()->create([
            'referrer_user_id' => $marketer->id,
            'referred_user_id' => $buyer->id,
        ]);
        $commission = ReferralCommission::factory()->create([
            'user_id' => $marketer->id,
            'balance' => 1100,
            'total_earned' => 1500,
            'total_payouts' => 400,
        ]);
        $otherCommission = ReferralCommission::factory()->create([
            'user_id' => $other->id,
            'balance' => 9999,
            'total_earned' => 10049,
            'total_payouts' => 50,
        ]);

        ReferralCommissionHistory::factory()->create([
            'referral_commission_id' => $commission->id,
            'referral_id' => $referral->id,
            'referred_user_id' => $buyer->id,
            'sale_amount' => 100000,
            'commission_amount' => 1000,
            'created_at' => now()->subDay(),
        ]);
        ReferralCommissionHistory::factory()->create([
            'referral_commission_id' => $commission->id,
            'referral_id' => $referral->id,
            'referred_user_id' => $buyer->id,
            'transaction_id' => 2,
            'sale_amount' => 50000,
            'commission_amount' => 500,
            'created_at' => now(),
        ]);
        ReferralCommissionHistory::factory()->create([
            'referral_commission_id' => $otherCommission->id,
            'commission_amount' => 9999,
        ]);
        ReferralPayoutHistory::factory()->create([
            'referral_commission_id' => $commission->id,
            'amount' => 400,
            'paid_at' => now(),
        ]);
        ReferralPayoutHistory::factory()->create([
            'referral_commission_id' => $otherCommission->id,
            'amount' => 50,
            'paid_at' => now()->subDay(),
        ]);

        Sanctum::actingAs($marketer);

        $this->signedApi('GET', '/api/user/referral/commission')
            ->assertOk()
            ->assertJsonPath('data.balance', 1100)
            ->assertJsonPath('data.total_earned', 1500)
            ->assertJsonPath('data.total_payouts', 400)
            ->assertJsonCount(2, 'data.history')
            ->assertJsonPath('data.history.0.referred_name', 'Buyer')
            ->assertJsonPath('data.history.0.sale_amount', 50000)
            ->assertJsonPath('data.history.0.commission_amount', 500)
            ->assertJsonPath('data.history.1.commission_amount', 1000)
            ->assertJsonCount(1, 'data.payout_history')
            ->assertJsonPath('data.payout_history.0.amount', 400)
            ->assertJsonMissing(['commission_amount' => 9999])
            ->assertJsonMissing(['amount' => 50])
            ->assertJsonMissing(['balance' => 9999])
            ->assertJsonMissing(['total_earned' => 10049]);
    }
}
