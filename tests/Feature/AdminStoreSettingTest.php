<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\StoreSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStoreSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_manage_store_settings(): void
    {
        Admin::factory()->create();

        $this->get(route('admin.store.edit'))
            ->assertRedirect(route('admin.login'));

        $this->put(route('admin.store.update'), [])
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_view_the_store_settings_form(): void
    {
        $admin = Admin::factory()->create();
        StoreSetting::factory()->create(['address' => 'Jl. Ahmad Yani, Pontianak']);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.store.edit'))
            ->assertOk()
            ->assertSee('Alamat, titik lokasi, dan rekening toko dipakai untuk ongkir dan pembayaran.')
            ->assertSee('Jl. Ahmad Yani, Pontianak');
    }

    public function test_admin_can_save_store_location_and_bank_account(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->put(route('admin.store.update'), $this->payload())
            ->assertRedirect(route('admin.store.edit'));

        $store = StoreSetting::query()->first();
        $this->assertInstanceOf(StoreSetting::class, $store);
        $this->assertSame('Jl. Ahmad Yani, Pontianak', $store->address);
        $this->assertSame('-0.0263300', $store->latitude);
        $this->assertSame('109.3425000', $store->longitude);
        $this->assertSame('BCA', $store->bank_name);
        $this->assertSame('1234567890', $store->bank_account_number);
        $this->assertSame('Serba Jaya', $store->bank_account_name);
    }

    public function test_saving_store_settings_again_updates_the_same_row(): void
    {
        $admin = Admin::factory()->create();
        StoreSetting::factory()->create();

        $this->actingAs($admin, 'admin')
            ->put(route('admin.store.update'), $this->payload([
                'bank_name' => 'Mandiri',
                'bank_account_number' => '987 654 321',
            ]))
            ->assertRedirect(route('admin.store.edit'));

        $this->assertSame(1, StoreSetting::query()->count());
        $this->assertSame('Mandiri', StoreSetting::query()->value('bank_name'));
        $this->assertSame('987654321', StoreSetting::query()->value('bank_account_number'));
    }

    public function test_store_settings_require_location_and_bank_account(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.store.edit'))
            ->put(route('admin.store.update'), [])
            ->assertRedirect(route('admin.store.edit'))
            ->assertSessionHasErrors([
                'address',
                'latitude',
                'longitude',
                'bank_name',
                'bank_account_number',
                'bank_account_name',
            ]);
    }

    public function test_store_coordinates_must_be_valid(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.store.edit'))
            ->put(route('admin.store.update'), $this->payload([
                'latitude' => '120',
                'longitude' => '200',
            ]))
            ->assertRedirect(route('admin.store.edit'))
            ->assertSessionHasErrors(['latitude', 'longitude']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'address' => 'Jl. Ahmad Yani, Pontianak',
            'latitude' => '-0.0263300',
            'longitude' => '109.3425000',
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Serba Jaya',
        ], $overrides);
    }
}
