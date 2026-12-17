<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GfCategoryImage;
use App\Models\GfProduct;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the admin dashboard, including products and categories that still need a photo.
     */
    public function index(): View
    {
        $this->authorize('viewAny', GfProduct::class);

        return view('admin.dashboard', [
            'missingProducts' => $this->missingProducts(),
            'missingCategories' => $this->missingCategories(),
        ]);
    }

    /**
     * @return Collection<int, GfProduct>
     */
    private function missingProducts(): Collection
    {
        if (! Schema::hasTable('gf_products') || ! Schema::hasTable('gf_product_details')) {
            return new Collection;
        }

        return GfProduct::query()
            ->select('id', 'code', 'name')
            ->whereDoesntHave('detail', function ($query): void {
                $query->whereNotNull('image_path')->where('image_path', '!=', '');
            })
            ->orderBy('code')
            ->get();
    }

    /**
     * @return Collection<int, GfProduct>
     */
    private function missingCategories(): Collection
    {
        if (! Schema::hasTable('gf_products') || ! Schema::hasTable('gf_category_images')) {
            return new Collection;
        }

        $photographed = GfCategoryImage::query()
            ->whereNotNull('image_path')
            ->where('image_path', '!=', '')
            ->pluck('group_id');

        $categories = GfProduct::query()
            ->select('group_id', 'group_name')
            ->where('group_name', '!=', '')
            ->groupBy('group_id', 'group_name')
            ->orderBy('group_name');

        if ($photographed->isNotEmpty()) {
            $categories->whereNotIn('group_id', $photographed);
        }

        return $categories->get();
    }
}
