<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSidebarTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sidebar_lists_menu_classifications_in_order(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeInOrder([
                'Dasbor',
                'Katalog',
                'Produk',
                'Kategori',
                'Banner',
                'Penjualan',
                'Pengguna',
                'Transaksi',
                'Voucher',
                'Pengaturan',
                'Toko',
                'Ongkir',
                'Jadwal',
                'Wilayah',
                'Integrasi GF',
                'Impor dari GF',
                'Sistem',
                'Admin',
                'Klien API',
            ]);
    }
}
