<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\ShippingSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminShippingSlotTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_manage_shipping_slots(): void
    {
        Admin::factory()->create();

        $this->get(route('admin.shipping-slots.index'))
            ->assertRedirect(route('admin.login'));

        $this->put(route('admin.shipping-slots.settings'), [
            'delivery_starts_at' => '08:00',
            'delivery_ends_at' => '21:00',
            'slot_capacity' => 5,
        ])
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_view_the_schedule_page(): void
    {
        $admin = Admin::factory()->create();
        ShippingSetting::factory()->create();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.shipping-slots.index'))
            ->assertOk()
            ->assertSee('Jam mulai')
            ->assertSee('Jam selesai')
            ->assertSee('Jumlah pengiriman per slot')
            ->assertSee('Hari libur')
            ->assertDontSee('08.00–09.00')
            ->assertDontSee('Tambah slot')
            ->assertDontSee('onsubmit="return confirm(', false);
    }

    public function test_admin_can_update_the_delivery_window_and_slot_capacity(): void
    {
        $admin = Admin::factory()->create();
        ShippingSetting::factory()->create();

        $this->actingAs($admin, 'admin')
            ->put(route('admin.shipping-slots.settings'), [
                'delivery_starts_at' => '09:00',
                'delivery_ends_at' => '12:00',
                'slot_capacity' => 8,
            ])
            ->assertRedirect(route('admin.shipping-slots.index'));

        $setting = ShippingSetting::current();

        $this->assertSame('09:00', ShippingSetting::deliveryStartsAt());
        $this->assertSame('12:00', ShippingSetting::deliveryEndsAt());
        $this->assertSame(8, $setting?->slot_capacity);
        $this->assertDatabaseHas('shipping_settings', [
            'delivery_starts_at' => '09:00:00',
            'delivery_ends_at' => '12:00:00',
            'slot_capacity' => 8,
        ]);
    }

    public function test_admin_cannot_save_a_delivery_window_that_ends_before_it_starts(): void
    {
        $admin = Admin::factory()->create();
        ShippingSetting::factory()->create();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.shipping-slots.index'))
            ->put(route('admin.shipping-slots.settings'), [
                'delivery_starts_at' => '21:00',
                'delivery_ends_at' => '08:00',
                'slot_capacity' => 5,
            ])
            ->assertRedirect(route('admin.shipping-slots.index'))
            ->assertSessionHasErrors(['delivery_ends_at']);

        $this->assertSame('08:00', ShippingSetting::deliveryStartsAt());
        $this->assertSame('21:00', ShippingSetting::deliveryEndsAt());
    }
}
