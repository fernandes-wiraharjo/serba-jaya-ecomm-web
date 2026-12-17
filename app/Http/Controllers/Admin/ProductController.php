<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateGfProductRequest;
use App\Models\GfProduct;
use App\Support\ProductImage;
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
        $product->load(['salePrices' => function ($query): void {
            $query->whereIn('level', [1, 2]);
        }]);

        if ($shopReady) {
            $product->load('detail');
        }

        return view('admin.products.edit', [
            'product' => $product,
            'shopReady' => $shopReady,
            'shopPriceLabels' => $this->shopPriceLabels(),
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
            'category',
            'kind',
            'weight',
            'reward_points',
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
}
