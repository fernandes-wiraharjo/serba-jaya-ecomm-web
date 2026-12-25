<?php

namespace Tests\Feature;

use App\Enums\VoucherApplyTo;
use App\Enums\VoucherValueType;
use App\Models\Admin;
use App\Models\GfProduct;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminVoucherTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_manage_vouchers(): void
    {
        Admin::factory()->create();
        $voucher = Voucher::factory()->create();

        $this->get(route('admin.vouchers.index'))
            ->assertRedirect(route('admin.login'));

        $this->post(route('admin.vouchers.store'), [])
            ->assertRedirect(route('admin.login'));

        $this->put(route('admin.vouchers.update', $voucher), [])
            ->assertRedirect(route('admin.login'));

        $this->delete(route('admin.vouchers.destroy', $voucher))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_view_the_voucher_index(): void
    {
        $admin = Admin::factory()->create();
        $voucher = Voucher::factory()->create(['code' => 'SJHEMAT25']);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.vouchers.index'))
            ->assertOk()
            ->assertSee('Kelola kode voucher untuk keranjang, produk, ongkir, atau kategori.')
            ->assertSee('SJHEMAT25')
            ->assertSee('Hapus voucher ini?', false)
            ->assertDontSee('onsubmit="return confirm(', false);
    }

    public function test_voucher_index_lists_selected_products_and_categories_in_an_info_dialog(): void
    {
        $admin = Admin::factory()->create();
        $rice = GfProduct::factory()->create([
            'code' => 'SMB0001',
            'name' => 'BERAS PULEN 5 KG',
            'group_id' => 1,
            'group_name' => 'BERAS & TEPUNG',
        ]);
        GfProduct::factory()->create([
            'group_id' => 4,
            'group_name' => 'MINUMAN',
        ]);
        $itemVoucher = Voucher::factory()->create([
            'code' => 'SJBERAS',
            'apply_to' => VoucherApplyTo::Items,
        ]);
        $itemVoucher->products()->attach($rice);
        $categoryVoucher = Voucher::factory()->create([
            'code' => 'SJMINUM',
            'apply_to' => VoucherApplyTo::Categories,
        ]);
        $categoryVoucher->categories()->create(['group_id' => 4]);
        Voucher::factory()->create([
            'code' => 'SJKARTU',
            'apply_to' => VoucherApplyTo::Cart,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.vouchers.index'))
            ->assertOk()
            ->assertSee('Lihat daftar SJBERAS', false)
            ->assertSee('SMB0001', false)
            ->assertSee('BERAS PULEN 5 KG', false)
            ->assertSee('Lihat daftar SJMINUM', false)
            ->assertSee('MINUMAN', false)
            ->assertDontSee('Lihat daftar SJKARTU', false);
    }

    public function test_create_form_prefills_an_editable_generated_code(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.vouchers.create'))
            ->assertOk()
            ->assertSee('Kode dibuat otomatis dan masih bisa diubah sebelum disimpan.')
            ->assertSee('Seluruh keranjang')
            ->assertSee('Total harga produk saja')
            ->assertSee('Ongkir saja')
            ->assertSee('Produk terpilih')
            ->assertSee('Kategori terpilih');
    }

    public function test_admin_can_create_a_fixed_cart_voucher(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.vouchers.store'), $this->payload([
                'code' => 'sjhemat25',
                'description' => '<p>Potongan <strong>Rp25.000</strong></p>',
            ]))
            ->assertRedirect();

        $this->assertDatabaseHas('vouchers', [
            'code' => 'SJHEMAT25',
            'apply_to' => VoucherApplyTo::Cart->value,
            'value_type' => VoucherValueType::Fixed->value,
            'value' => 25000,
            'min_purchase' => 100000,
            'usage_limit' => 50,
        ]);
    }

    public function test_percentage_voucher_requires_a_maximum_amount(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.vouchers.create'))
            ->post(route('admin.vouchers.store'), $this->payload([
                'value_type' => VoucherValueType::Percentage->value,
                'value' => 10,
                'max_amount' => null,
            ]))
            ->assertRedirect(route('admin.vouchers.create'))
            ->assertSessionHasErrors(['max_amount']);
    }

    public function test_selected_items_voucher_requires_products(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.vouchers.create'))
            ->post(route('admin.vouchers.store'), $this->payload([
                'apply_to' => VoucherApplyTo::Items->value,
            ]))
            ->assertRedirect(route('admin.vouchers.create'))
            ->assertSessionHasErrors(['product_ids']);
    }

    public function test_admin_can_create_a_voucher_for_selected_products_and_categories(): void
    {
        $admin = Admin::factory()->create();
        $rice = GfProduct::factory()->create(['group_id' => 1, 'group_name' => 'BERAS & TEPUNG']);
        $drink = GfProduct::factory()->create(['group_id' => 4, 'group_name' => 'MINUMAN']);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.vouchers.store'), $this->payload([
                'code' => 'SJBERAS',
                'apply_to' => VoucherApplyTo::Items->value,
                'product_ids' => [$rice->id],
            ]))
            ->assertRedirect();

        $itemVoucher = Voucher::query()->where('code', 'SJBERAS')->first();
        $this->assertInstanceOf(Voucher::class, $itemVoucher);
        $this->assertEqualsCanonicalizing([$rice->id], $itemVoucher->products()->pluck('gf_products.id')->all());

        $this->actingAs($admin, 'admin')
            ->post(route('admin.vouchers.store'), $this->payload([
                'code' => 'SJMINUM',
                'apply_to' => VoucherApplyTo::Categories->value,
                'group_ids' => [4],
            ]))
            ->assertRedirect();

        $categoryVoucher = Voucher::query()->where('code', 'SJMINUM')->first();
        $this->assertInstanceOf(Voucher::class, $categoryVoucher);
        $this->assertSame([4], $categoryVoucher->categories()->pluck('group_id')->all());
        $this->assertDatabaseMissing('voucher_products', [
            'voucher_code' => $categoryVoucher->code,
            'gf_product_id' => $drink->id,
        ]);
    }

    public function test_admin_can_update_and_delete_a_voucher(): void
    {
        $admin = Admin::factory()->create();
        $voucher = Voucher::factory()->create([
            'code' => 'SJLAMA',
            'value' => 10000,
        ]);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.vouchers.update', $voucher), $this->payload([
                'code' => 'SJBARU',
                'value' => 15000,
                'apply_to' => VoucherApplyTo::Shipping->value,
                'min_shipping_cost' => 20000,
            ]))
            ->assertRedirect(route('admin.vouchers.edit', $voucher));

        $this->assertDatabaseHas('vouchers', [
            'code' => 'SJLAMA',
            'value' => 15000,
            'apply_to' => VoucherApplyTo::Shipping->value,
            'min_shipping_cost' => 20000,
        ]);
        $this->assertDatabaseMissing('vouchers', [
            'code' => 'SJBARU',
        ]);

        $this->actingAs($admin, 'admin')
            ->delete(route('admin.vouchers.destroy', $voucher))
            ->assertRedirect(route('admin.vouchers.index'));

        $this->assertDatabaseMissing('vouchers', [
            'code' => 'SJLAMA',
        ]);
    }

    public function test_edit_form_locks_the_voucher_code(): void
    {
        $admin = Admin::factory()->create();
        $voucher = Voucher::factory()->create(['code' => 'SJKUNCI']);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.vouchers.edit', $voucher))
            ->assertOk()
            ->assertSee('SJKUNCI')
            ->assertSee('Kode hanya bisa diubah saat membuat voucher, sebelum disimpan.')
            ->assertDontSee('name="code"', false);
    }

    public function test_voucher_code_must_be_unique(): void
    {
        $admin = Admin::factory()->create();
        Voucher::factory()->create(['code' => 'SJHEMAT25']);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.vouchers.create'))
            ->post(route('admin.vouchers.store'), $this->payload([
                'code' => 'SJHEMAT25',
            ]))
            ->assertRedirect(route('admin.vouchers.create'))
            ->assertSessionHasErrors(['code']);
    }

    public function test_end_date_cannot_be_before_start_date(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.vouchers.create'))
            ->post(route('admin.vouchers.store'), $this->payload([
                'starts_on' => '2026-12-31',
                'ends_on' => '2026-12-01',
            ]))
            ->assertRedirect(route('admin.vouchers.create'))
            ->assertSessionHasErrors(['ends_on']);
    }

    public function test_admin_can_upload_a_voucher_image(): void
    {
        Storage::fake('public');
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.vouchers.store'), $this->payload([
                'code' => 'SJGAMBAR',
                'image' => UploadedFile::fake()->image('voucher.jpg', 800, 400),
            ]))
            ->assertRedirect();

        $voucher = Voucher::query()->where('code', 'SJGAMBAR')->first();
        $this->assertInstanceOf(Voucher::class, $voucher);
        $this->assertSame('public', $voucher->image_disk);
        $this->assertNotNull($voucher->image_path);
        $this->assertStringStartsWith('images/vouchers/SJGAMBAR/', $voucher->image_path);
        Storage::disk('public')->assertExists($voucher->image_path);
    }

    public function test_description_drops_links_and_scripts(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.vouchers.store'), $this->payload([
                'code' => 'SJDESK',
                'description' => '<p>Hemat <strong>hari ini</strong></p><a href="https://example.test">tautan</a><script>alert(1)</script>',
            ]))
            ->assertRedirect();

        $this->assertSame(
            '<p>Hemat <strong>hari ini</strong></p>tautan',
            Voucher::query()->where('code', 'SJDESK')->value('description'),
        );
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'code' => 'SJTEST01',
            'description' => '<p>Voucher tes</p>',
            'apply_to' => VoucherApplyTo::Cart->value,
            'value_type' => VoucherValueType::Fixed->value,
            'value' => 25000,
            'min_purchase' => 100000,
            'usage_limit' => 50,
        ], $overrides);
    }
}
