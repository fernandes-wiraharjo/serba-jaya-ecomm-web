<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\IndexProductsRequest;
use App\Models\GfCategoryImage;
use App\Models\GfProduct;
use App\Models\GfProductSalePrice;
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
     * Price sorting uses the unit price, which is GF sale-price level 1.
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
     *         "image_url": "http://localhost:8120/storage/product-images/1/a31907a4-a66f-4619-8f9a-6a273e59d300.webp",
     *         "stock": 415,
     *         "unit": "PCS",
     *         "unit_price": 74400,
     *         "bulk_price": 892200,
     *         "bulk_unit": "DUS",
     *         "reward_points": 0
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
                'salePrices' => function ($query): void {
                    $query->whereIn('level', [1, 2]);
                },
            ]);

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
            'price_asc' => $products->orderBy($this->unitPriceQuery())->orderBy('id'),
            'price_desc' => $products->orderByDesc($this->unitPriceQuery())->orderByDesc('id'),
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
                     * @example http://localhost:8120/storage/product-images/1/a31907a4-a66f-4619-8f9a-6a273e59d300.webp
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
                     * @example 892200
                     */
                    'bulk_price' => $this->priceAmount($product, 2),
                    /**
                     * @example DUS
                     */
                    'bulk_unit' => $product->salePrices->firstWhere('level', 2)?->unit,
                    /**
                     * @example 0
                     */
                    'reward_points' => $product->detail?->reward_points ?? 0,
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
     * Unit price used for low-to-high and high-to-low sorting.
     *
     * @return Builder<GfProductSalePrice>
     */
    private function unitPriceQuery(): Builder
    {
        return GfProductSalePrice::query()
            ->select('amount')
            ->whereColumn('gf_product_id', 'gf_products.id')
            ->where('level', 1)
            ->limit(1);
    }

    private function priceAmount(GfProduct $product, int $level): ?int
    {
        $amount = $product->salePrices->firstWhere('level', $level)?->amount;

        return $amount === null ? null : (int) $amount;
    }
}
