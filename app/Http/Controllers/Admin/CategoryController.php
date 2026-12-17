<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateCategoryImageRequest;
use App\Models\GfCategoryImage;
use App\Models\GfProduct;
use App\Support\CategoryImage;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class CategoryController extends Controller
{
    /**
     * List GF groups so an admin can attach the shop image for each category.
     */
    public function index(): View
    {
        $this->authorize('viewAny', GfProduct::class);

        $catalogReady = Schema::hasTable('gf_products');
        $imagesReady = Schema::hasTable('gf_category_images');

        /** @var Collection<int, GfProduct> $categories */
        $categories = new Collection;
        $images = new Collection;

        if ($catalogReady) {
            $categories = GfProduct::query()
                ->select('group_id', 'group_name')
                ->selectRaw('COUNT(*) as products_count')
                ->where('group_name', '!=', '')
                ->groupBy('group_id', 'group_name')
                ->orderBy('group_name')
                ->get();

            if ($imagesReady) {
                $images = GfCategoryImage::query()
                    ->whereIn('group_id', $categories->pluck('group_id'))
                    ->get()
                    ->keyBy('group_id');
            }
        }

        return view('admin.categories.index', [
            'catalogReady' => $catalogReady,
            'imagesReady' => $imagesReady,
            'categories' => $categories,
            'images' => $images,
        ]);
    }

    /**
     * Show the image form for one GF group.
     */
    public function edit(int $group): View
    {
        $this->authorize('viewAny', GfProduct::class);

        return view('admin.categories.edit', [
            'category' => $this->category($group),
            'image' => $this->image($group),
            'imagesReady' => Schema::hasTable('gf_category_images'),
        ]);
    }

    /**
     * Store, replace, or remove the shop image for one GF group.
     */
    public function update(UpdateCategoryImageRequest $request, int $group, CategoryImage $images): RedirectResponse
    {
        $this->category($group);

        if (! Schema::hasTable('gf_category_images')) {
            return redirect()
                ->route('admin.categories.edit', $group)
                ->with('error', 'Jalankan migrasi gambar kategori sebelum menyimpan.');
        }

        $image = GfCategoryImage::query()->firstOrNew([
            'group_id' => $group,
        ]);
        $previousDisk = $image->image_disk;
        $previousPath = $image->image_path;

        if ($request->file('image') instanceof UploadedFile) {
            $stored = $images->store($request->file('image'), $group, $previousDisk, $previousPath);
            $image->fill([
                'image_disk' => $stored['disk'],
                'image_path' => $stored['path'],
            ])->save();
        } elseif ($request->boolean('remove_image') && $image->exists) {
            $images->delete($previousDisk, $previousPath);
            $image->fill([
                'image_disk' => null,
                'image_path' => null,
            ])->save();
        }

        return redirect()
            ->route('admin.categories.edit', $group)
            ->with('success', 'Gambar kategori disimpan.');
    }

    /**
     * The GF group identified by its imported group id.
     */
    private function category(int $group): GfProduct
    {
        $category = GfProduct::query()
            ->select('group_id', 'group_name')
            ->selectRaw('COUNT(*) as products_count')
            ->where('group_id', $group)
            ->where('group_name', '!=', '')
            ->groupBy('group_id', 'group_name')
            ->orderBy('group_name')
            ->first();

        abort_if($category === null, 404);

        return $category;
    }

    private function image(int $group): ?GfCategoryImage
    {
        if (! Schema::hasTable('gf_category_images')) {
            return null;
        }

        return GfCategoryImage::query()->where('group_id', $group)->first();
    }
}
