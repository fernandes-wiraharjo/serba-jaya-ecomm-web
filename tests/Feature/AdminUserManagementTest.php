<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Admin;
use App\Models\Referral;
use App\Models\ReferralCode;
use App\Models\ReferralCommission;
use App\Models\ReferralCommissionHistory;
use App\Models\ReferralPayoutHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Number;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_view_app_users(): void
    {
        Admin::factory()->create();

        $this->get(route('admin.users.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_view_app_users(): void
    {
        $admin = Admin::factory()->create();
        $user = User::factory()->create([
            'name' => 'Buyer',
            'email' => 'buyer@example.com',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Buyer')
            ->assertSee('buyer@example.com')
            ->assertSee('Reguler')
            ->assertSee('Lihat detail')
            ->assertSee('Jadikan marketing')
            ->assertSee('Naikkan pengguna ini menjadi marketing?', false)
            ->assertSee('Ini membuat kode referral mereka.', false)
            ->assertSee('data-confirm-button="Lanjut"', false);

        $this->assertSame(UserRole::Reguler, $user->fresh()->role);
    }

    public function test_admin_can_view_one_app_user(): void
    {
        $admin = Admin::factory()->create();
        $user = User::factory()->create([
            'name' => 'Buyer',
            'email' => 'buyer@example.com',
            'phone' => '6281234567890',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.users.show', $user))
            ->assertOk()
            ->assertSee('Buyer')
            ->assertSee('buyer@example.com')
            ->assertSee('6281234567890')
            ->assertSee('Reguler')
            ->assertSee('Kembali ke pengguna')
            ->assertSee('Komisi')
            ->assertSee('Belum ada penjualan.')
            ->assertSee('Belum ada pencairan.')
            ->assertSee('Rp '.Number::format(0, locale: 'id'), false);
    }

    public function test_admin_user_details_show_commission_balance_and_history(): void
    {
        $admin = Admin::factory()->create();
        $marketer = User::factory()->marketing()->create(['name' => 'Mina']);
        $buyer = User::factory()->create(['name' => 'Buyer']);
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
        ReferralCommissionHistory::factory()->create([
            'referral_commission_id' => $commission->id,
            'referral_id' => $referral->id,
            'referred_user_id' => $buyer->id,
            'sale_amount' => 100000,
            'commission_amount' => 1000,
            'created_at' => '2026-12-01 09:00:00',
        ]);
        ReferralPayoutHistory::factory()->create([
            'referral_commission_id' => $commission->id,
            'amount' => 400,
            'paid_at' => '2026-12-05 09:00:00',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.users.show', $marketer))
            ->assertOk()
            ->assertSee('Rp '.Number::format(1100, locale: 'id'), false)
            ->assertSee('Rp '.Number::format(1500, locale: 'id'), false)
            ->assertSee('Rp '.Number::format(400, locale: 'id'), false)
            ->assertSee('Rp '.Number::format(100000, locale: 'id'), false)
            ->assertSee('Rp '.Number::format(1000, locale: 'id'), false)
            ->assertSee('Buyer')
            ->assertSee('1 Des 2026')
            ->assertSee('5 Des 2026');
    }

    public function test_admin_upgrade_sets_marketing_and_issues_one_referral_code(): void
    {
        $admin = Admin::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.users.upgrade', $user))
            ->assertRedirect(route('admin.users.index'));

        $user->refresh();

        $this->assertSame(UserRole::Marketing, $user->role);
        $this->assertNotNull($user->referralCode);
        $this->assertSame(7, strlen($user->referralCode->code));
        $this->assertSame(1, ReferralCode::query()->where('user_id', $user->id)->count());
    }

    public function test_admin_cannot_upgrade_a_marketing_user_again(): void
    {
        $admin = Admin::factory()->create();
        $user = User::factory()->marketing()->create();
        $code = ReferralCode::factory()->create([
            'user_id' => $user->id,
            'code' => 'K7MQ2P9',
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.users.upgrade', $user))
            ->assertForbidden();

        $this->assertSame('K7MQ2P9', $code->fresh()->code);
        $this->assertSame(1, ReferralCode::query()->where('user_id', $user->id)->count());
    }
}
