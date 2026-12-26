<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\ShippingRate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminShippingRateTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_manage_shipping_rates(): void
    {
        Admin::factory()->create();
        $rate = ShippingRate::factory()->create();

        $this->get(route('admin.shipping-rates.index'))
            ->assertRedirect(route('admin.login'));

        $this->post(route('admin.shipping-rates.store'), [])
            ->assertRedirect(route('admin.login'));

        $this->put(route('admin.shipping-rates.update', $rate), [])
            ->assertRedirect(route('admin.login'));

        $this->delete(route('admin.shipping-rates.destroy', $rate))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_view_the_shipping_rate_index(): void
    {
        $admin = Admin::factory()->create();
        ShippingRate::factory()->create([
            'min_km' => '0.00',
            'max_km' => '5.00',
            'priority_price' => 15000,
            'scheduled_price' => 10000,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.shipping-rates.index'))
            ->assertOk()
            ->assertSee('Atur tarif kurir toko berdasarkan jarak.')
            ->assertSee('0–5 km')
            ->assertSee('Rp 15.000')
            ->assertSee('Rp 10.000')
            ->assertSee('Hapus tarif ongkir ini?', false)
            ->assertDontSee('onsubmit="return confirm(', false);
    }

    public function test_admin_can_create_a_shipping_rate(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.shipping-rates.store'), $this->payload())
            ->assertRedirect(route('admin.shipping-rates.index'));

        $rate = ShippingRate::query()->first();
        $this->assertInstanceOf(ShippingRate::class, $rate);
        $this->assertSame('0.00', $rate->min_km);
        $this->assertSame('5.00', $rate->max_km);
        $this->assertSame(15000, $rate->priority_price);
        $this->assertSame(10000, $rate->scheduled_price);
    }

    public function test_create_requires_the_range_and_both_prices(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.shipping-rates.create'))
            ->post(route('admin.shipping-rates.store'), [])
            ->assertRedirect(route('admin.shipping-rates.create'))
            ->assertSessionHasErrors(['min_km', 'max_km', 'priority_price', 'scheduled_price']);
    }

    public function test_end_distance_must_be_greater_than_start_distance(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.shipping-rates.create'))
            ->post(route('admin.shipping-rates.store'), $this->payload([
                'min_km' => '5',
                'max_km' => '5',
            ]))
            ->assertRedirect(route('admin.shipping-rates.create'))
            ->assertSessionHasErrors(['max_km']);
    }

    public function test_overlapping_distance_ranges_are_rejected(): void
    {
        $admin = Admin::factory()->create();
        ShippingRate::factory()->create([
            'min_km' => '0.00',
            'max_km' => '5.00',
        ]);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.shipping-rates.create'))
            ->post(route('admin.shipping-rates.store'), $this->payload([
                'min_km' => '4',
                'max_km' => '8',
            ]))
            ->assertRedirect(route('admin.shipping-rates.create'))
            ->assertSessionHasErrors(['min_km']);
    }

    public function test_adjacent_distance_ranges_can_share_the_boundary(): void
    {
        $admin = Admin::factory()->create();
        ShippingRate::factory()->create([
            'min_km' => '0.00',
            'max_km' => '5.00',
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.shipping-rates.store'), $this->payload([
                'min_km' => '5',
                'max_km' => '10',
                'priority_price' => 20000,
                'scheduled_price' => 14000,
            ]))
            ->assertRedirect(route('admin.shipping-rates.index'));

        $this->assertSame(2, ShippingRate::query()->count());
    }

    public function test_admin_can_update_a_shipping_rate(): void
    {
        $admin = Admin::factory()->create();
        $rate = ShippingRate::factory()->create();

        $this->actingAs($admin, 'admin')
            ->put(route('admin.shipping-rates.update', $rate), $this->payload([
                'priority_price' => 18000,
                'scheduled_price' => 12000,
            ]))
            ->assertRedirect(route('admin.shipping-rates.index'));

        $rate->refresh();
        $this->assertSame(18000, $rate->priority_price);
        $this->assertSame(12000, $rate->scheduled_price);
    }

    public function test_admin_can_delete_a_shipping_rate(): void
    {
        $admin = Admin::factory()->create();
        $rate = ShippingRate::factory()->create();

        $this->actingAs($admin, 'admin')
            ->delete(route('admin.shipping-rates.destroy', $rate))
            ->assertRedirect(route('admin.shipping-rates.index'));

        $this->assertDatabaseMissing('shipping_rates', ['id' => $rate->id]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'min_km' => '0',
            'max_km' => '5',
            'priority_price' => 15000,
            'scheduled_price' => 10000,
        ], $overrides);
    }
}
