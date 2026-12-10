<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Admin;
use App\Models\ReferralCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            ->assertSee('View details')
            ->assertSee('Marketing')
            ->assertSee('Upgrade this user to marketing?', false)
            ->assertSee('This creates their referral code.', false)
            ->assertSee('data-confirm-button="Continue"', false);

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
            ->assertSee('Back to users');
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
