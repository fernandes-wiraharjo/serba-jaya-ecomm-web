<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\ShippingClosedDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminShippingClosedDateTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_manage_closed_dates(): void
    {
        Admin::factory()->create();
        $closedDate = ShippingClosedDate::factory()->create();

        $this->get(route('admin.shipping-closed-dates.create'))
            ->assertRedirect(route('admin.login'));

        $this->post(route('admin.shipping-closed-dates.store'), [])
            ->assertRedirect(route('admin.login'));

        $this->put(route('admin.shipping-closed-dates.update', $closedDate), [])
            ->assertRedirect(route('admin.login'));

        $this->delete(route('admin.shipping-closed-dates.destroy', $closedDate))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_view_closed_dates_on_the_schedule_page(): void
    {
        $this->travelTo('2026-12-26 03:00:00');
        $admin = Admin::factory()->create();
        ShippingClosedDate::factory()->create([
            'closed_on' => '2026-12-25',
            'reason' => 'Natal',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.shipping-slots.index'))
            ->assertOk()
            ->assertSee('Tambah hari tutup')
            ->assertSee('Natal')
            ->assertSee('Selesai')
            ->assertSee('Hapus hari tutup ini?', false)
            ->assertDontSee('onsubmit="return confirm(', false);
    }

    public function test_closed_dates_show_upcoming_active_and_ended_status(): void
    {
        $this->travelTo('2026-12-26 03:00:00');
        $admin = Admin::factory()->create();
        ShippingClosedDate::factory()->create([
            'closed_on' => '2026-12-25',
            'reason' => 'Natal',
        ]);
        ShippingClosedDate::factory()->create([
            'closed_on' => '2026-12-26',
            'reason' => 'Toko tutup',
        ]);
        ShippingClosedDate::factory()->create([
            'closed_on' => '2026-12-27',
            'reason' => 'Lebaran',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.shipping-slots.index'))
            ->assertOk()
            ->assertSee('Selesai')
            ->assertSee('Aktif')
            ->assertSee('Mendatang');
    }

    public function test_admin_can_create_a_closed_date(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.shipping-closed-dates.store'), [
                'closed_on' => '2026-12-25',
                'reason' => 'Natal',
            ])
            ->assertRedirect(route('admin.shipping-slots.index'));

        $this->assertDatabaseHas('shipping_closed_dates', [
            'closed_on' => '2026-12-25',
            'reason' => 'Natal',
        ]);
        $this->assertSame(1, ShippingClosedDate::query()->count());
    }

    public function test_admin_can_create_a_closed_date_range(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.shipping-closed-dates.store'), [
                'closed_on' => '2027-03-20',
                'closed_until' => '2027-03-22',
                'reason' => 'Lebaran',
            ])
            ->assertRedirect(route('admin.shipping-slots.index'));

        $this->assertDatabaseHas('shipping_closed_dates', [
            'closed_on' => '2027-03-20',
            'reason' => 'Lebaran',
        ]);
        $this->assertDatabaseHas('shipping_closed_dates', [
            'closed_on' => '2027-03-21',
            'reason' => 'Lebaran',
        ]);
        $this->assertDatabaseHas('shipping_closed_dates', [
            'closed_on' => '2027-03-22',
            'reason' => 'Lebaran',
        ]);
        $this->assertSame(3, ShippingClosedDate::query()->count());
    }

    public function test_admin_can_view_the_closed_date_range_form(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.shipping-closed-dates.create'))
            ->assertOk()
            ->assertSee('Tanggal mulai')
            ->assertSee('Tanggal selesai')
            ->assertSee('Kosongkan tanggal selesai jika hanya satu hari');
    }

    public function test_duplicate_closed_dates_are_rejected(): void
    {
        $admin = Admin::factory()->create();
        ShippingClosedDate::factory()->create([
            'closed_on' => '2026-12-25',
        ]);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.shipping-closed-dates.create'))
            ->post(route('admin.shipping-closed-dates.store'), [
                'closed_on' => '2026-12-25',
                'reason' => 'Toko tutup',
            ])
            ->assertRedirect(route('admin.shipping-closed-dates.create'))
            ->assertSessionHasErrors(['closed_on' => 'Salah satu tanggal di rentang ini sudah ditutup.']);

        $this->assertSame(1, ShippingClosedDate::query()->count());
    }

    public function test_a_closed_date_range_is_rejected_when_one_day_is_already_closed(): void
    {
        $admin = Admin::factory()->create();
        ShippingClosedDate::factory()->create([
            'closed_on' => '2027-03-21',
        ]);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.shipping-closed-dates.create'))
            ->post(route('admin.shipping-closed-dates.store'), [
                'closed_on' => '2027-03-20',
                'closed_until' => '2027-03-22',
                'reason' => 'Lebaran',
            ])
            ->assertRedirect(route('admin.shipping-closed-dates.create'))
            ->assertSessionHasErrors(['closed_on' => 'Salah satu tanggal di rentang ini sudah ditutup.']);

        $this->assertDatabaseMissing('shipping_closed_dates', [
            'closed_on' => '2027-03-20',
        ]);
        $this->assertSame(1, ShippingClosedDate::query()->count());
    }

    public function test_a_closed_date_range_is_rejected_when_the_end_is_before_the_start(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.shipping-closed-dates.create'))
            ->post(route('admin.shipping-closed-dates.store'), [
                'closed_on' => '2027-03-22',
                'closed_until' => '2027-03-20',
                'reason' => 'Lebaran',
            ])
            ->assertRedirect(route('admin.shipping-closed-dates.create'))
            ->assertSessionHasErrors(['closed_until' => 'Tanggal selesai harus sama atau setelah tanggal mulai.']);

        $this->assertSame(0, ShippingClosedDate::query()->count());
    }

    public function test_a_closed_date_range_longer_than_31_days_is_rejected(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.shipping-closed-dates.create'))
            ->post(route('admin.shipping-closed-dates.store'), [
                'closed_on' => '2027-03-01',
                'closed_until' => '2027-04-01',
                'reason' => 'Terlalu panjang',
            ])
            ->assertRedirect(route('admin.shipping-closed-dates.create'))
            ->assertSessionHasErrors(['closed_until' => 'Rentang hari tutup maksimal 31 hari.']);

        $this->assertSame(0, ShippingClosedDate::query()->count());
    }

    public function test_admin_can_update_a_closed_date(): void
    {
        $admin = Admin::factory()->create();
        $closedDate = ShippingClosedDate::factory()->create([
            'closed_on' => '2026-12-25',
            'reason' => 'Natal',
        ]);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.shipping-closed-dates.update', $closedDate), [
                'closed_on' => '2026-12-26',
                'reason' => 'Toko tutup',
            ])
            ->assertRedirect(route('admin.shipping-slots.index'));

        $this->assertDatabaseHas('shipping_closed_dates', [
            'id' => $closedDate->id,
            'closed_on' => '2026-12-26',
            'reason' => 'Toko tutup',
        ]);
    }

    public function test_admin_can_delete_a_closed_date(): void
    {
        $admin = Admin::factory()->create();
        $closedDate = ShippingClosedDate::factory()->create();

        $this->actingAs($admin, 'admin')
            ->delete(route('admin.shipping-closed-dates.destroy', $closedDate))
            ->assertRedirect(route('admin.shipping-slots.index'));

        $this->assertDatabaseMissing('shipping_closed_dates', [
            'id' => $closedDate->id,
        ]);
    }

    public function test_closed_date_reason_is_escaped_on_the_schedule_page(): void
    {
        $admin = Admin::factory()->create();
        ShippingClosedDate::factory()->create([
            'reason' => '<script>alert(1)</script>',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.shipping-slots.index'))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }
}
