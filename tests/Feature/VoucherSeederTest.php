<?php

namespace Tests\Feature;

use App\Enums\VoucherApplyTo;
use App\Enums\VoucherValueType;
use App\Models\Voucher;
use Database\Seeders\VoucherSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoucherSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_development_environment_seeds_the_sample_vouchers_without_images(): void
    {
        $this->app['env'] = 'development';

        $this->seed(VoucherSeeder::class);

        $this->assertSame(3, Voucher::query()->count());

        $drink = Voucher::query()->find('SJDRINK12');
        $this->assertInstanceOf(Voucher::class, $drink);
        $this->assertSame(VoucherApplyTo::Categories, $drink->apply_to);
        $this->assertSame(VoucherValueType::Percentage, $drink->value_type);
        $this->assertSame(12, $drink->value);
        $this->assertSame(12000, $drink->max_amount);
        $this->assertSame(50000, $drink->min_purchase);
        $this->assertNull($drink->usage_limit);
        $this->assertNull($drink->image_disk);
        $this->assertNull($drink->image_path);
        $this->assertSame([4, 5], $drink->categories()->orderBy('group_id')->pluck('group_id')->all());

        $newYear = Voucher::query()->find('SJNEWYEAR10K');
        $this->assertInstanceOf(Voucher::class, $newYear);
        $this->assertSame(VoucherApplyTo::Cart, $newYear->apply_to);
        $this->assertSame(VoucherValueType::Fixed, $newYear->value_type);
        $this->assertSame(10000, $newYear->value);
        $this->assertSame(100000, $newYear->min_purchase);
        $this->assertSame(100, $newYear->usage_limit);
        $this->assertNull($newYear->image_path);

        $products = Voucher::query()->find('SJPROD25');
        $this->assertInstanceOf(Voucher::class, $products);
        $this->assertSame(VoucherApplyTo::Products, $products->apply_to);
        $this->assertSame(VoucherValueType::Percentage, $products->value_type);
        $this->assertSame(25, $products->value);
        $this->assertSame(25000, $products->max_amount);
        $this->assertSame(50, $products->usage_limit);
        $this->assertNull($products->image_path);
    }

    public function test_voucher_seeder_does_not_run_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->app->make(VoucherSeeder::class)->run();

        $this->assertSame(0, Voucher::query()->count());
    }

    public function test_reseeding_keeps_an_uploaded_voucher_image(): void
    {
        $this->app['env'] = 'development';
        $this->seed(VoucherSeeder::class);

        $voucher = Voucher::query()->find('SJNEWYEAR10K');
        $this->assertInstanceOf(Voucher::class, $voucher);
        $voucher->update([
            'image_disk' => 's3',
            'image_path' => 'images/vouchers/SJNEWYEAR10K/custom.webp',
        ]);

        $this->seed(VoucherSeeder::class);

        $voucher->refresh();
        $this->assertSame('s3', $voucher->image_disk);
        $this->assertSame('images/vouchers/SJNEWYEAR10K/custom.webp', $voucher->image_path);
        $this->assertSame(3, Voucher::query()->count());
    }
}
