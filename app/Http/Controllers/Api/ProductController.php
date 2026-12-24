<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\IndexProductsRequest;
use App\Models\GfCategoryImage;
use App\Models\GfProduct;
use App\Models\GfProductPromoPrice;
use App\Models\GfProductSalePrice;
use App\Models\GfProductUnit;
use App\Support\RewardPoints;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Schema;

class ProductController extends ApiController
{
    private const int PER_PAGE = 20;

    /**
     * List shop categories.
     *
     * Public. A user token is not required. Returns each distinct GF group used by an active product, in alphabetical order.
     *
     * Example from the live catalog.
     *
     * ```json
     * {
     *   "success": true,
     *   "message": "Categories retrieved.",
     *   "data": {
     *     "categories": [
     *       {"name": "BERAS & TEPUNG", "image_url": null},
     *       {"name": "BUMBU DAPUR", "image_url": null},
     *       {"name": "KEBUTUHAN RUMAH", "image_url": null},
     *       {"name": "MAKANAN RINGAN", "image_url": null},
     *       {"name": "MIE INSTAN", "image_url": null},
     *       {"name": "MINUMAN", "image_url": null},
     *       {"name": "MINYAK & GULA", "image_url": null},
     *       {"name": "SUSU & KOPI", "image_url": null}
     *     ]
     *   },
     *   "errors": null
     * }
     * ```
     */
    public function categories(): JsonResponse
    {
        $groups = GfProduct::query()
            ->select('group_id', 'group_name')
            ->where('status', 'Aktif')
            ->where('group_name', '!=', '')
            ->distinct()
            ->orderBy('group_name')
            ->get();

        $images = Schema::hasTable('gf_category_images')
            ? GfCategoryImage::query()
                ->whereIn('group_id', $groups->pluck('group_id'))
                ->get()
                ->keyBy('group_id')
            : collect();

        return $this->success(
            data: [
                'categories' => $groups->map(fn (GfProduct $group): array => [
                    /**
                     * @example "BERAS & TEPUNG"
                     */
                    'name' => $group->group_name,
                    /**
                     * @example null
                     */
                    'image_url' => $images->get($group->group_id)?->image_url,
                ])->values()->all(),
            ],
            message: 'Categories retrieved.',
        );
    }

    /**
     * List shop products.
     *
     * Public. A user token is not required. Only products marked Aktif are returned.
     * `sort` accepts `newest` (default), `name_asc`, `name_desc`, `price_asc` (low to high), and `price_desc` (high to low).
     * Price sorting uses the unit price the shop charges: the active promo when one is in effect, otherwise GF sale-price level 1.
     * `unit_promo_price` and `bulk_promo_price` are null unless that level has a promo in effect. Strike `unit_price` or `bulk_price` when its promo price is present.
     * `reward_points` is 1 point for every full Rp 20.000 of the unit price charged. An active unit promo is used when one is in effect; otherwise the GF level-1 price is used. A remainder below Rp 20.000 earns no point.
     * `stock` is the GF remaining stock in the base unit. `bulk_conversion` is how many base units are in one `bulk_unit`, for example 12 PCS in 1 DUS. It is null when the product has no bulk unit.
     * `category` matches the GF group name exactly. `keyword` matches the product name or the GF group name.
     *
     * Example product SMB0001 from the live catalog.
     *
     * ```json
     * {
     *   "success": true,
     *   "message": "Products retrieved.",
     *   "data": {
     *     "products": [
     *       {
     *         "id": 1,
     *         "code": "SMB0001",
     *         "name": "BERAS PULEN 5 KG",
     *         "category": "BERAS & TEPUNG",
     *         "description": "lorem ipsum",
     *         "image_url": "http://localhost:8120/storage/images/products/1/a31907a4-a66f-4619-8f9a-6a273e59d300.webp",
     *         "stock": 415,
     *         "unit": "PCS",
     *         "unit_price": 74400,
     *         "unit_promo_price": null,
     *         "bulk_price": 892200,
     *         "bulk_promo_price": null,
     *         "bulk_unit": "DUS",
     *         "bulk_conversion": 12,
     *         "reward_points": 3
     *       }
     *     ],
     *     "current_page": 1,
     *     "per_page": 20,
     *     "total": 202,
     *     "last_page": 11
     *   },
     *   "errors": null
     * }
     * ```
     */
    public function index(IndexProductsRequest $request): JsonResponse
    {
        $sort = $request->validated('sort') ?? 'newest';
        $category = $request->validated('category');
        $keyword = $request->validated('keyword');

        $products = GfProduct::query()
            ->where('status', 'Aktif')
            ->with([
                'detail',
                'units',
                'salePrices' => function ($query): void {
                    $query->whereIn('level', [1, 2]);
                },
            ]);

        if (Schema::hasTable('gf_product_promo_prices')) {
            $products->with(['promoPrices' => function ($query): void {
                $query->whereIn('level', [1, 2]);
            }]);
        }

        if (is_string($category) && $category !== '') {
            $products->where('group_name', $category);
        }

        if (is_string($keyword) && $keyword !== '') {
            $like = '%'.$keyword.'%';

            $products->where(function ($query) use ($like): void {
                $query->whereLike('name', $like)
                    ->orWhereLike('group_name', $like);
            });
        }

        match ($sort) {
            'name_asc' => $products->orderBy('name')->orderBy('id'),
            'name_desc' => $products->orderByDesc('name')->orderByDesc('id'),
            'price_asc' => $this->orderByEffectiveUnitPrice($products, 'asc'),
            'price_desc' => $this->orderByEffectiveUnitPrice($products, 'desc'),
            default => $products->latest()->orderByDesc('id'),
        };

        $page = $products->paginate(self::PER_PAGE);

        return $this->success(
            data: [
                'products' => $page->getCollection()->map(fn (GfProduct $product): array => [
                    /**
                     * @example 1
                     */
                    'id' => $product->id,
                    /**
                     * @example SMB0001
                     */
                    'code' => $product->code,
                    /**
                     * @example "BERAS PULEN 5 KG"
                     */
                    'name' => $product->name,
                    /**
                     * @example "BERAS & TEPUNG"
                     */
                    'category' => $product->group_name !== '' ? $product->group_name : null,
                    /**
                     * @example "lorem ipsum"
                     */
                    'description' => $product->detail?->description,
                    /**
                     * @example http://localhost:8120/storage/images/products/1/a31907a4-a66f-4619-8f9a-6a273e59d300.webp
                     */
                    'image_url' => $product->detail?->image_url,
                    /**
                     * @example 415
                     */
                    'stock' => $product->stock,
                    /**
                     * @example PCS
                     */
                    'unit' => $product->base_unit,
                    /**
                     * @example 74400
                     */
                    'unit_price' => $this->priceAmount($product, 1),
                    /**
                     * @example null
                     */
                    'unit_promo_price' => $this->promoAmount($product, 1),
                    /**
                     * @example 892200
                     */
                    'bulk_price' => $this->priceAmount($product, 2),
                    /**
                     * @example null
                     */
                    'bulk_promo_price' => $this->promoAmount($product, 2),
                    /**
                     * @example DUS
                     */
                    'bulk_unit' => $product->salePrices->firstWhere('level', 2)?->unit,
                    /**
                     * @example 12
                     */
                    'bulk_conversion' => $this->bulkConversion($product),
                    /**
                     * @example 3
                     */
                    'reward_points' => RewardPoints::fromUnitPrice($this->promoAmount($product, 1) ?? $this->priceAmount($product, 1)),
                ])->all(),
                /**
                 * @example 1
                 */
                'current_page' => $page->currentPage(),
                /**
                 * @example 20
                 */
                'per_page' => $page->perPage(),
                /**
                 * @example 202
                 */
                'total' => $page->total(),
                /**
                 * @example 11
                 */
                'last_page' => $page->lastPage(),
            ],
            message: 'Products retrieved.',
        );
    }

    /**
     * Sort by the unit price the shop charges. An active level-1 promo replaces the GF price.
     *
     * @param  Builder<GfProduct>  $products
     */
    private function orderByEffectiveUnitPrice(Builder $products, string $direction): Builder
    {
        $direction = $direction === 'desc' ? 'desc' : 'asc';

        if (! Schema::hasTable('gf_product_promo_prices')) {
            $query = GfProductSalePrice::query()
                ->select('amount')
                ->whereColumn('gf_product_id', 'gf_products.id')
                ->where('level', 1)
                ->limit(1);

            return $direction === 'desc'
                ? $products->orderByDesc($query)->orderByDesc('id')
                : $products->orderBy($query)->orderBy('id');
        }

        $today = GfProductPromoPrice::shopToday();

        return $products->orderByRaw(
            'coalesce((select amount from gf_product_promo_prices where gf_product_id = gf_products.id and level = 1 and (starts_on is null or starts_on <= ?) and (ends_on is null or ends_on >= ?) limit 1), (select amount from gf_product_sale_prices where gf_product_id = gf_products.id and level = 1 limit 1)) '.$direction,
            [$today, $today],
        )->orderBy('id', $direction);
    }

    private function bulkConversion(GfProduct $product): ?int
    {
        $bulkUnit = $product->salePrices->firstWhere('level', 2)?->unit;

        if (! is_string($bulkUnit) || $bulkUnit === '') {
            return null;
        }

        $matched = $product->units->first(
            fn (GfProductUnit $unit): bool => strcasecmp($unit->name, $bulkUnit) === 0,
        );

        if (! $matched instanceof GfProductUnit) {
            return null;
        }

        return max(1, $matched->conversion);
    }

    private function priceAmount(GfProduct $product, int $level): ?int
    {
        $amount = $product->salePrices->firstWhere('level', $level)?->amount;

        return $amount === null ? null : (int) $amount;
    }

    private function promoAmount(GfProduct $product, int $level): ?int
    {
        if (! $product->relationLoaded('promoPrices')) {
            return null;
        }

        $promo = $product->promoPrices->firstWhere('level', $level);

        if (! $promo instanceof GfProductPromoPrice || ! $promo->isActive()) {
            return null;
        }

        return (int) $promo->amount;
    }
}
