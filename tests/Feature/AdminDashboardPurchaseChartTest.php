<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardPurchaseChartTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_paid_purchase_totals_for_the_last_fourteen_jakarta_days(): void
    {
        $this->travelTo('2026-12-27 10:00:00');

        $admin = Admin::factory()->create();
        Transaction::factory()->paymentConfirmed()->create([
            'payable_amount' => 125000,
            'created_at' => '2026-12-27 10:00:00',
        ]);
        Transaction::factory()->finished()->create([
            'payable_amount' => 50000,
            'created_at' => '2026-12-14 03:00:00',
        ]);
        Transaction::factory()->create([
            'payable_amount' => 999000,
            'created_at' => '2026-12-27 10:00:00',
        ]);
        Transaction::factory()->paymentRejected()->create([
            'payable_amount' => 888000,
            'created_at' => '2026-12-27 10:00:00',
        ]);
        Transaction::factory()->paymentConfirmed()->create([
            'payable_amount' => 777000,
            'created_at' => '2026-12-13 16:00:00',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Grafik pembelian')
            ->assertSee('Rp 175.000')
            ->assertSee('2 pesanan dibayar')
            ->assertSee('27 Des')
            ->assertDontSee('Rp 999.000')
            ->assertDontSee('Rp 888.000')
            ->assertDontSee('Rp 777.000');
    }

    public function test_dashboard_groups_purchases_by_jakarta_calendar_day(): void
    {
        $this->travelTo('2026-12-27 18:30:00');

        $admin = Admin::factory()->create();
        Transaction::factory()->shipped()->create([
            'payable_amount' => 111000,
            'created_at' => '2026-12-27 16:00:00',
        ]);
        Transaction::factory()->readyForPickup()->create([
            'payable_amount' => 222000,
            'created_at' => '2026-12-27 18:00:00',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Rp 333.000')
            ->assertSee('2 pesanan dibayar')
            ->assertSee('27 Des: Rp 111.000', false)
            ->assertSee('28 Des: Rp 222.000', false);
    }
}
