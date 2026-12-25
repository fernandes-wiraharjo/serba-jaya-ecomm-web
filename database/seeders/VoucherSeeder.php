<?php

namespace Database\Seeders;

use App\Enums\VoucherApplyTo;
use App\Enums\VoucherValueType;
use App\Models\Voucher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;

class VoucherSeeder extends Seeder
{
    /**
     * Seed the current voucher samples in every environment except production.
     */
    public function run(): void
    {
        if (App::environment('production')) {
            return;
        }

        foreach ($this->vouchers() as $voucherData) {
            $groupIds = $voucherData['group_ids'];
            unset($voucherData['group_ids']);

            $voucher = Voucher::query()->updateOrCreate(
                ['code' => $voucherData['code']],
                $voucherData,
            );

            $voucher->categories()->delete();

            foreach ($groupIds as $groupId) {
                $voucher->categories()->create(['group_id' => $groupId]);
            }
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function vouchers(): array
    {
        return [
            [
                'code' => 'SJDRINK12',
                'description' => '<p>Segarkan harimu dengan diskon 12% produk minuman</p><p>Berlaku selama bulan Desember 2026</p><p>Minimum belanja 50.000 maksimal diskon 12.000</p>',
                'apply_to' => VoucherApplyTo::Categories,
                'value_type' => VoucherValueType::Percentage,
                'value' => 12,
                'max_amount' => 12000,
                'min_purchase' => 50000,
                'min_shipping_cost' => null,
                'starts_on' => '2026-12-25',
                'ends_on' => '2026-12-31',
                'usage_limit' => null,
                'used_count' => 0,
                'group_ids' => [4, 5],
            ],
            [
                'code' => 'SJNEWYEAR10K',
                'description' => '<p><b>Diskon 10k Minimal Belanja 100k</b></p><p><br></p><ul><li>Berlaku 100 transaksi pertama</li><li>Periode 25 Desember 2026 sampai 7 Januari 2027</li></ul>',
                'apply_to' => VoucherApplyTo::Cart,
                'value_type' => VoucherValueType::Fixed,
                'value' => 10000,
                'max_amount' => null,
                'min_purchase' => 100000,
                'min_shipping_cost' => null,
                'starts_on' => '2026-12-25',
                'ends_on' => '2027-01-07',
                'usage_limit' => 100,
                'used_count' => 0,
                'group_ids' => [],
            ],
            [
                'code' => 'SJPROD25',
                'description' => '<p><b>Diskon 25% maksimal Rp 25.000</b></p><p><br></p><ul><li>Berlaku 25 Desember 2026-31 Januari 2027</li><li>Minimal belanja 100.000</li><li>Diskon tidak berlaku untuk ongkos kirim</li><li>Hanya untuk 50 transaksi pertama</li></ul>',
                'apply_to' => VoucherApplyTo::Products,
                'value_type' => VoucherValueType::Percentage,
                'value' => 25,
                'max_amount' => 25000,
                'min_purchase' => 10000,
                'min_shipping_cost' => null,
                'starts_on' => '2026-12-25',
                'ends_on' => '2027-01-31',
                'usage_limit' => 50,
                'used_count' => 0,
                'group_ids' => [],
            ],
        ];
    }
}
