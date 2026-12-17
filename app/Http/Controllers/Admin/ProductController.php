<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateGfProductRequest;
use App\Models\GfProduct;
use App\Support\ProductImage;
use App\Support\RewardPoints;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Number;
use Illuminate\View\View;

class ProductController extends Controller
{
    /**
     * Display products imported from GF.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', GfProduct::class);

        $catalogReady = Schema::hasTable('gf_products');
        $shopReady = $this->shopReady();
        $promosReady = $this->promosReady();
        $search = $request->string('q')->trim()->substr(0, 100)->toString();

        $products = null;

        if ($catalogReady) {
            $query = GfProduct::query()
                ->with(['salePrices' => function ($query): void {
                    $query->whereIn('level', [1, 2]);
                }])
                ->orderBy('code');

            if ($shopReady) {
                $query->with('detail');
            }

            if ($promosReady) {
                $query->with(['promoPrices' => function ($query): void {
                    $query->whereIn('level', [1, 2]);
                }]);
            }

            if ($search !== '') {
                $like = '%'.$search.'%';

                $query->where(function ($query) use ($like): void {
                    $query->whereLike('code', $like)
                        ->orWhereLike('name', $like)
                        ->orWhereLike('group_name', $like);
                });
            }

            $products = $query->paginate(20)->onEachSide(1)->withQueryString();
        }

        return view('admin.products.index', [
            'catalogReady' => $catalogReady,
            'products' => $products,
            'search' => $search,
            'shopPriceLabels' => $this->shopPriceLabels(),
            'promosReady' => $promosReady,
            'rupiah' => fn (int $amount): string => 'Rp '.Number::format($amount, locale: 'id'),
        ]);
    }

    /**
     * Show the shop fields for a GF product.
     */
    public function edit(GfProduct $product): View
    {
        $this->authorize('update', $product);

        $shopReady = $this->shopReady();
        $promosReady = $this->promosReady();
        $product->load(['salePrices' => function ($query): void {
            $query->whereIn('level', [1, 2]);
        }]);

        if ($shopReady) {
            $product->load('detail');
        }

        if ($promosReady) {
            $product->load(['promoPrices' => function ($query): void {
                $query->whereIn('level', [1, 2]);
            }]);
        }

        return view('admin.products.edit', [
            'product' => $product,
            'shopReady' => $shopReady,
            'promosReady' => $promosReady,
            'shopPriceLabels' => $this->shopPriceLabels(),
            'rewardPoints' => RewardPoints::fromUnitPrice($this->chargedUnitAmount($product)),
            'rupiah' => fn (int $amount): string => 'Rp '.Number::format($amount, locale: 'id'),
        ]);
    }

    /**
     * Save shop fields without changing the GF catalog.
     */
    public function update(UpdateGfProductRequest $request, GfProduct $product, ProductImage $images): RedirectResponse
    {
        if (! $this->shopReady()) {
            return redirect()
                ->route('admin.products.edit', $product)
                ->with('error', 'Jalankan migrasi toko produk yang tertunda sebelum menyimpan.');
        }

        $detail = $product->detail()->firstOrNew();
        $previousDisk = $detail->image_disk;
        $previousPath = $detail->image_path;

        $detail->fill($request->safe()->only([
            'description',
            'weight',
        ]))->save();

        if ($request->file('image') instanceof UploadedFile) {
            $stored = $images->store($request->file('image'), $product, $previousDisk, $previousPath);
            $detail->update([
                'image_disk' => $stored['disk'],
                'image_path' => $stored['path'],
            ]);
        } elseif ($request->boolean('remove_image')) {
            $images->delete($previousDisk, $previousPath);
            $detail->update([
                'image_disk' => null,
                'image_path' => null,
            ]);
        }

        $this->savePromos($request, $product);

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('success', 'Detail produk disimpan.');
    }

    /**
     * Prices the shop sells. GF level 1 is the unit price and level 2 is the bulk quantity.
     *
     * @return array<int, string>
     */
    private function shopPriceLabels(): array
    {
        return [
            1 => 'Harga satuan',
            2 => 'Harga grosir',
        ];
    }

    /**
     * Shop tables are created by a migration the catalog import does not require.
     */
    private function shopReady(): bool
    {
        return Schema::hasTable('gf_product_details')
            && Schema::hasTable('gf_product_quantity_prices');
    }

    private function promosReady(): bool
    {
        return Schema::hasTable('gf_product_promo_prices');
    }

    /**
     * The unit price the shop charges: the active level-1 promo, otherwise the GF level-1 price.
     */
    private function chargedUnitAmount(GfProduct $product): ?int
    {
        if ($this->promosReady()) {
            $promo = $product->promoPrices->firstWhere('level', 1);

            if ($promo?->isActive()) {
                return (int) $promo->amount;
            }
        }

        $amount = $product->salePrices->firstWhere('level', 1)?->amount;

        return $amount === null ? null : (int) $amount;
    }

    /**
     * An empty promo amount restores that level to the GF price. Dates are optional together.
     */
    private function savePromos(UpdateGfProductRequest $request, GfProduct $product): void
    {
        if (! $this->promosReady() || ! is_array($request->validated('promos'))) {
            return;
        }

        foreach ([1, 2] as $level) {
            $promo = $request->validated("promos.$level");
            $amount = is_array($promo) ? ($promo['amount'] ?? null) : null;

            if ($amount === null || $amount === '') {
                $product->promoPrices()->where('level', $level)->delete();

                continue;
            }

            $product->promoPrices()->updateOrCreate(
                ['level' => $level],
                [
                    'amount' => $amount,
                    'starts_on' => $promo['starts_on'] ?? null,
                    'ends_on' => $promo['ends_on'] ?? null,
                ],
            );
        }
    }
}
