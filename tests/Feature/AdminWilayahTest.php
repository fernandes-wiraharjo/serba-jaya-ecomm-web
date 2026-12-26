<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminWilayahTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_manage_delivery_areas(): void
    {
        Admin::factory()->create();
        Wilayah::factory()->create();

        $this->get(route('admin.wilayah.index'))
            ->assertRedirect(route('admin.login'));

        $this->post(route('admin.wilayah.sync'))
            ->assertRedirect(route('admin.login'));

        $this->put(route('admin.wilayah.update'), [
            'kode' => '61',
            'is_active' => true,
        ])->assertRedirect(route('admin.login'));
    }

    public function test_admin_sees_inactive_provinces_and_the_sync_confirmation(): void
    {
        $admin = Admin::factory()->create();
        Wilayah::factory()->create([
            'kode' => '61',
            'nama' => 'Kalimantan Barat',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.wilayah.index'))
            ->assertOk()
            ->assertSee('Wilayah pengantaran')
            ->assertSee('Kalimantan Barat', false)
            ->assertSee('Sinkronkan data wilayah?', false)
            ->assertDontSee('onsubmit="return confirm(', false)
            ->assertDontSee('window.location.reload()', false);
    }

    public function test_enabling_a_city_enables_its_districts_and_villages_without_the_province(): void
    {
        $admin = Admin::factory()->create();
        $this->pontianakTree();

        $this->actingAs($admin, 'admin')
            ->putJson(route('admin.wilayah.update'), [
                'kode' => '61.71',
                'is_active' => true,
            ])
            ->assertOk()
            ->assertJsonPath('item.kode', '61.71')
            ->assertJsonPath('item.is_active', true)
            ->assertJsonPath('ancestors.0.kode', '61')
            ->assertJsonPath('ancestors.0.is_active', false)
            ->assertJsonPath('ancestors.0.active_descendant_count', 3)
            ->assertJsonPath('active_count', 3);

        $this->assertDatabaseHas('wilayah', ['kode' => '61', 'is_active' => false]);
        $this->assertDatabaseHas('wilayah', ['kode' => '61.72', 'is_active' => false]);
        $this->assertDatabaseHas('wilayah', ['kode' => '61.71', 'is_active' => true]);
        $this->assertDatabaseHas('wilayah', ['kode' => '61.71.01', 'is_active' => true]);
        $this->assertDatabaseHas('wilayah', ['kode' => '61.71.01.1002', 'is_active' => true]);
    }

    public function test_disabling_a_city_disables_its_descendants(): void
    {
        $admin = Admin::factory()->create();
        $this->pontianakTree(activeCity: true);

        $this->actingAs($admin, 'admin')
            ->putJson(route('admin.wilayah.update'), [
                'kode' => '61.71',
                'is_active' => false,
            ])
            ->assertOk()
            ->assertJsonPath('item.is_active', false)
            ->assertJsonPath('active_count', 0);

        $this->assertDatabaseHas('wilayah', ['kode' => '61.71', 'is_active' => false]);
        $this->assertDatabaseHas('wilayah', ['kode' => '61.71.01', 'is_active' => false]);
        $this->assertDatabaseHas('wilayah', ['kode' => '61.71.01.1002', 'is_active' => false]);
    }

    public function test_update_returns_validation_error_when_the_code_is_missing(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->putJson(route('admin.wilayah.update'), [
                'is_active' => true,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.kode.0', 'Wilayah wajib dipilih.');
    }

    public function test_children_returns_only_the_direct_children(): void
    {
        $admin = Admin::factory()->create();
        $this->pontianakTree();

        $this->actingAs($admin, 'admin')
            ->getJson(route('admin.wilayah.children', ['parent' => '61.71']))
            ->assertOk()
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.kode', '61.71.01')
            ->assertJsonPath('items.0.nama', 'Pontianak Selatan');
    }

    public function test_search_escapes_a_wilayah_name_in_the_page_and_returns_matches(): void
    {
        $admin = Admin::factory()->create();
        Wilayah::factory()->create([
            'kode' => '61',
            'nama' => "Kota <script>alert('xss')</script>",
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.wilayah.index'))
            ->assertOk()
            ->assertSee('\\\\u003Cscript\\\\u003E', false)
            ->assertDontSee("<script>alert('xss')</script>", false);

        $this->actingAs($admin, 'admin')
            ->getJson(route('admin.wilayah.search', ['q' => 'Kota']))
            ->assertOk()
            ->assertJsonPath('items.0.kode', '61');
    }

    public function test_sync_inserts_new_wilayah_as_inactive_and_keeps_an_existing_active_flag(): void
    {
        $admin = Admin::factory()->create();
        Wilayah::factory()->create([
            'kode' => '61.71',
            'nama' => 'Nama lama',
            'parent_kode' => '61',
            'level' => 2,
            'is_active' => true,
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://raw.githubusercontent.com/cahyadsn/wilayah/refs/heads/master/db/wilayah.sql' => Http::response($this->dump()),
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.wilayah.sync'))
            ->assertRedirect(route('admin.wilayah.index'))
            ->assertSessionHas('success');

        Http::assertSent(fn ($request): bool => $request->url() === 'https://raw.githubusercontent.com/cahyadsn/wilayah/refs/heads/master/db/wilayah.sql');

        $this->assertDatabaseHas('wilayah', [
            'kode' => '61',
            'nama' => 'Kalimantan Barat',
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('wilayah', [
            'kode' => '61.71',
            'nama' => 'Kota Pontianak',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('wilayah', [
            'kode' => '61.71.01',
            'nama' => 'Pontianak Selatan',
            'parent_kode' => '61.71',
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('wilayah', [
            'kode' => '61.71.01.1002',
            'nama' => "Pasi Kuala Ba'u",
            'is_active' => false,
        ]);
        $this->assertSame(4, Wilayah::query()->count());
    }

    public function test_sync_returns_an_error_and_keeps_existing_rows_when_the_download_fails(): void
    {
        $admin = Admin::factory()->create();
        Wilayah::factory()->create([
            'kode' => '61',
            'nama' => 'Kalimantan Barat',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://raw.githubusercontent.com/cahyadsn/wilayah/refs/heads/master/db/wilayah.sql' => Http::response('', 500),
        ]);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.wilayah.index'))
            ->post(route('admin.wilayah.sync'))
            ->assertRedirect(route('admin.wilayah.index'))
            ->assertSessionHas('error', 'Gagal mengunduh data wilayah.');

        $this->assertDatabaseHas('wilayah', [
            'kode' => '61',
            'nama' => 'Kalimantan Barat',
        ]);
        $this->assertSame(1, Wilayah::query()->count());
    }

    private function pontianakTree(bool $activeCity = false): void
    {
        Wilayah::factory()->create([
            'kode' => '61',
            'nama' => 'Kalimantan Barat',
            'parent_kode' => null,
            'level' => 1,
        ]);
        Wilayah::factory()->create([
            'kode' => '61.72',
            'nama' => 'Kota Singkawang',
            'parent_kode' => '61',
            'level' => 2,
        ]);
        Wilayah::factory()->create([
            'kode' => '61.71',
            'nama' => 'Kota Pontianak',
            'parent_kode' => '61',
            'level' => 2,
            'is_active' => $activeCity,
        ]);
        Wilayah::factory()->create([
            'kode' => '61.71.01',
            'nama' => 'Pontianak Selatan',
            'parent_kode' => '61.71',
            'level' => 3,
            'is_active' => $activeCity,
        ]);
        Wilayah::factory()->create([
            'kode' => '61.71.01.1002',
            'nama' => 'Benuamelayu Laut',
            'parent_kode' => '61.71.01',
            'level' => 4,
            'is_active' => $activeCity,
        ]);
    }

    private function dump(): string
    {
        return <<<'SQL'
INSERT INTO wilayah (kode, nama)
VALUES
('61','Kalimantan Barat'),
('61.71','Kota Pontianak'),
('61.71.01','Pontianak Selatan'),
('61.71.01.1002','Pasi Kuala Ba''u');
SQL;
    }
}
