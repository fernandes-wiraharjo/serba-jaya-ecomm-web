<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\GfImport;
use App\Models\GfProduct;
use App\Models\GfPromotion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class GfImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_open_the_gf_import_page(): void
    {
        Admin::factory()->create();

        $this->get(route('admin.gf.import'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_view_the_gf_import_page(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.gf.import'))
            ->assertOk()
            ->assertSee('Integrasi GF')
            ->assertSee('Impor dari GF')
            ->assertSee('0 produk dari GF.')
            ->assertSee('GF adalah sumber kebenaran untuk stok.')
            ->assertSee('Impor berkas GF ini?', false)
            ->assertSee('Produk yang cocok diperbarui dari berkas, termasuk stok.', false)
            ->assertSee('Catatan impor')
            ->assertSee('Belum ada impor.')
            ->assertDontSee('Run the pending GF migration before importing.');
    }

    public function test_import_requires_an_xml_or_xlsx_file(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.gf.import'))
            ->post(route('admin.gf.import.store'))
            ->assertRedirect(route('admin.gf.import'))
            ->assertSessionHasErrors('file');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.gf.import'))
            ->post(route('admin.gf.import.store'), [
                'file' => UploadedFile::fake()->create('notes.txt', 10),
            ])
            ->assertRedirect(route('admin.gf.import'))
            ->assertSessionHasErrors('file');

        $this->assertSame(0, GfImport::query()->count());
    }

    public function test_xml_import_creates_a_product_and_a_later_import_updates_it(): void
    {
        $this->travelTo('2026-12-12 15:40:00');
        $admin = Admin::factory()->create(['name' => 'Agent Test']);

        $this->upload($admin, $this->catalogXml([
            $this->productXml('SMB0001', 'BERAS PULEN 5 KG', 415, promo: true, units: 2),
        ]), 'master-barang.xml')
            ->assertRedirect(route('admin.gf.import'))
            ->assertSessionHas('success', 'Impor GF selesai. Dibuat 1, diperbarui 0.');

        $product = GfProduct::query()->where('code', 'SMB0001')->first();

        $this->assertNotNull($product);
        $this->assertSame('BERAS PULEN 5 KG', $product->name);
        $this->assertSame(1, $product->group_id);
        $this->assertSame('BERAS & TEPUNG', $product->group_name);
        $this->assertSame('PCS', $product->base_unit);
        $this->assertSame(415, $product->stock);
        $this->assertNull($product->status);
        $this->assertSame(['PCS', 'DUS'], $product->units->pluck('name')->all());
        $this->assertSame(12, $product->units[1]->conversion);
        $this->assertSame(2, $product->units[1]->gf_unit_id);
        $this->assertSame(62000, $product->purchasePrices->first()->amount);
        $this->assertSame(1, $product->purchasePrices->first()->gf_unit_id);
        $this->assertSame(74400, $product->salePrices[0]->amount);
        $this->assertSame(892200, $product->salePrices[1]->amount);
        $this->assertSame('DUS', $product->salePrices[1]->unit);

        $promotion = $product->promotions()->first();

        $this->assertInstanceOf(GfPromotion::class, $promotion);
        $this->assertSame('2026-11-23', $promotion->starts_on->toDateString());
        $this->assertSame('2026-12-31', $promotion->ends_on->toDateString());
        $this->assertSame(2, $promotion->discount_percent_1);
        $this->assertSame('PROMOSI AKHIR TAHUN', $promotion->note);
        $this->assertSame(0, $promotion->prices->first()->special_price);

        $this->upload($admin, $this->catalogXml([
            $this->productXml('SMB0001', 'BERAS BARU', 3, promo: false, units: 1),
        ]), 'master-barang.xml')
            ->assertSessionHas('success', 'Impor GF selesai. Dibuat 0, diperbarui 1.');

        $product->refresh();

        $this->assertSame(1, GfProduct::query()->count());
        $this->assertSame('BERAS BARU', $product->name);
        $this->assertSame(3, $product->stock);
        $this->assertSame(['PCS'], $product->units()->pluck('name')->all());
        $this->assertSame(1, $product->salePrices()->count());
        $this->assertSame(0, $product->promotions()->count());
        $this->assertSame(2, GfImport::query()->count());
        $this->assertDatabaseHas('gf_imports', [
            'admin_id' => $admin->id,
            'admin_name' => 'Agent Test',
            'filename' => 'master-barang.xml',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.gf.import'))
            ->assertSee('Agent Test')
            ->assertSee('master-barang.xml')
            ->assertSee(now()->locale('id')->translatedFormat('j M Y H:i'), false);
    }

    public function test_import_leaves_products_missing_from_the_file(): void
    {
        $admin = Admin::factory()->create();

        $this->upload($admin, $this->catalogXml([
            $this->productXml('SMB0001', 'BERAS PULEN 5 KG', 415, promo: false, units: 1),
            $this->productXml('SMB0002', 'BERAS PREMIUM 5 KG', 10, promo: false, units: 1),
        ]), 'master-barang.xml');

        $this->upload($admin, $this->catalogXml([
            $this->productXml('SMB0002', 'BERAS PREMIUM 5 KG', 4, promo: false, units: 1),
        ]), 'master-barang.xml')
            ->assertSessionHas('success', 'Impor GF selesai. Dibuat 0, diperbarui 1.');

        $this->assertSame(415, GfProduct::query()->where('code', 'SMB0001')->firstOrFail()->stock);
        $this->assertSame(4, GfProduct::query()->where('code', 'SMB0002')->firstOrFail()->stock);
    }

    public function test_xlsx_import_replaces_stock_and_stores_status(): void
    {
        $admin = Admin::factory()->create();

        $this->upload($admin, $this->catalogXml([
            $this->productXml('SMB0001', 'BERAS PULEN 5 KG', 415, promo: false, units: 2),
        ]), 'master-barang.xml');

        $this->upload($admin, $this->spreadsheet(), 'master-barang.xlsx')
            ->assertSessionHas('success', 'Impor GF selesai. Dibuat 0, diperbarui 1.');

        $product = GfProduct::query()->where('code', 'SMB0001')->first();

        $this->assertNotNull($product);
        $this->assertSame(10, $product->stock);
        $this->assertSame('Aktif', $product->status);
        $this->assertSame(['PCS'], $product->units->pluck('name')->all());
        $this->assertNull($product->units->first()->gf_unit_id);
        $this->assertNull($product->purchasePrices->first()->gf_unit_id);
        $this->assertSame(74400, $product->salePrices->first()->amount);

        $promotion = $product->promotions()->first();

        $this->assertInstanceOf(GfPromotion::class, $promotion);
        $this->assertSame('2026-11-23', $promotion->starts_on->toDateString());
        $this->assertSame(2, $promotion->discount_percent_1);
        $this->assertSame(0, $promotion->gf_unit_id);
    }

    public function test_import_rejects_xml_that_is_not_a_gf_export(): void
    {
        $admin = Admin::factory()->create();

        $this->upload($admin, '<catalog></catalog>', 'notes.xml')
            ->assertRedirect(route('admin.gf.import'))
            ->assertSessionHas('error', 'Berkas ini bukan ekspor produk GF.');

        $this->assertSame(0, GfProduct::query()->count());
        $this->assertSame(0, GfImport::query()->count());
    }

    private function upload(Admin $admin, string $contents, string $name): TestResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'gf');
        file_put_contents($path, $contents);

        return $this->actingAs($admin, 'admin')
            ->from(route('admin.gf.import'))
            ->post(route('admin.gf.import.store'), [
                'file' => new UploadedFile($path, $name, null, null, true),
            ]);
    }

    /**
     * @param  list<string>  $products
     */
    private function catalogXml(array $products): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?><masterBarang>'.implode('', $products).'</masterBarang>';
    }

    private function productXml(string $code, string $name, int $stock, bool $promo, int $units): string
    {
        $secondUnit = $units > 1 ? '<satuan id="2" konversi="12">DUS</satuan>' : '';
        $secondPrice = $units > 1
            ? '<hargaJual satuanId="2" satuan="DUS" per="1" mataUang="1" level="2">892200</hargaJual>'
            : '';
        $promoXml = $promo
            ? '<promo dari="2026-11-23" sampai="2026-12-31" sat="0" catatan="PROMOSI AKHIR TAHUN"><diskonPersen urutan="1">2</diskonPersen><diskonPersen urutan="2">0</diskonPersen><diskonPersen urutan="3">0</diskonPersen><diskonNilai>0</diskonNilai><levelJual level="1"><hargaSpesial>0</hargaSpesial><diskonPersen urutan="1">0</diskonPersen><diskonPersen urutan="2">0</diskonPersen><diskonPersen urutan="3">0</diskonPersen></levelJual></promo>'
            : '';

        return '<barang><kode>'.$code.'</kode><nama>'.$name.'</nama><group id="1">BERAS &amp; TEPUNG</group><satuanDasar>PCS</satuanDasar><satuan id="1" konversi="1">PCS</satuan>'.$secondUnit.'<hargaBeli satuanId="1" satuan="PCS" per="1" mataUang="1">62000</hargaBeli><hargaJual satuanId="1" satuan="PCS" per="1" mataUang="1" level="1">74400</hargaJual>'.$secondPrice.$promoXml.'<sisaStock>'.$stock.'</sisaStock></barang>';
    }

    private function spreadsheet(): string
    {
        $spreadsheet = new Spreadsheet;
        $products = $spreadsheet->getActiveSheet();
        $products->fromArray([
            ['Kode Barang', 'Nama Barang', 'ID Grup', 'Grup', 'Satuan Dasar', 'Sisa Stok', 'Status', 'Satuan 1', 'Konversi 1', 'Harga Beli', 'Satuan Harga Beli', 'Per Harga Beli', 'Mata Uang Harga Beli', 'Harga Jual 1', 'Satuan Harga Jual 1', 'Per Harga Jual 1', 'Mata Uang Harga Jual 1'],
            ['SMB0001', 'BERAS PULEN 5 KG', 1, 'BERAS & TEPUNG', 'PCS', 10, 'Aktif', 'PCS', 1, 62000, 'PCS', 1, 1, 74400, 'PCS', 1, 1],
        ]);

        $promotions = $spreadsheet->createSheet();
        $promotions->fromArray([
            ['Kode Barang', 'Nama Barang', 'Mulai', 'Berakhir', 'ID Satuan', 'Catatan', 'Diskon % 1', 'Diskon % 2', 'Diskon % 3', 'Diskon Nilai', 'Harga Spesial 1', 'Diskon % 1.1', 'Diskon % 1.2', 'Diskon % 1.3'],
            ['SMB0001', 'BERAS PULEN 5 KG', '2026-11-23', '2026-12-31', 0, 'PROMOSI AKHIR TAHUN', 2, 0, 0, 0, 0, 0, 0, 0],
        ]);

        $path = tempnam(sys_get_temp_dir(), 'gf');
        (new Xlsx($spreadsheet))->save($path);

        return (string) file_get_contents($path);
    }
}
