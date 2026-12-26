<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReorderBannersRequest;
use App\Http\Requests\Admin\StoreBannerRequest;
use App\Http\Requests\Admin\UpdateBannerRequest;
use App\Models\Banner;
use App\Support\BannerImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class BannerController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Banner::class);

        $ready = Schema::hasTable('banners');

        return view('admin.banners.index', [
            'ready' => $ready,
            'banners' => $ready ? Banner::query()->ordered()->get() : collect(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Banner::class);

        return view('admin.banners.create', [
            'ready' => Schema::hasTable('banners'),
        ]);
    }

    public function store(StoreBannerRequest $request, BannerImage $images): RedirectResponse
    {
        if (! Schema::hasTable('banners')) {
            return redirect()
                ->route('admin.banners.create')
                ->with('error', 'Jalankan migrasi banner sebelum menyimpan.');
        }

        $banner = DB::transaction(function () use ($request, $images): Banner {
            $banner = Banner::query()->create([
                ...$this->attributes($request),
                'sort_order' => ((int) Banner::query()->max('sort_order')) + 1,
            ]);
            $this->storeImage($banner, $request, $images);

            return $banner;
        });

        return redirect()
            ->route('admin.banners.index')
            ->with('success', 'Banner berhasil dibuat.');
    }

    public function edit(Banner $banner): View
    {
        $this->authorize('update', $banner);

        return view('admin.banners.edit', [
            'banner' => $banner,
        ]);
    }

    public function update(UpdateBannerRequest $request, Banner $banner, BannerImage $images): RedirectResponse
    {
        DB::transaction(function () use ($request, $banner, $images): void {
            $banner->update($this->attributes($request));
            $this->storeImage($banner, $request, $images);
        });

        return redirect()
            ->route('admin.banners.index')
            ->with('success', 'Banner berhasil diperbarui.');
    }

    public function destroy(Banner $banner, BannerImage $images): RedirectResponse
    {
        $this->authorize('delete', $banner);

        $images->delete($banner->image_disk, $banner->image_path);
        $banner->delete();

        return redirect()
            ->route('admin.banners.index')
            ->with('success', 'Banner berhasil dihapus.');
    }

    public function reorder(ReorderBannersRequest $request): JsonResponse
    {
        $ids = array_map('intval', $request->validated('ids'));

        DB::transaction(function () use ($ids): void {
            foreach ($ids as $index => $id) {
                Banner::query()->whereKey($id)->update(['sort_order' => $index + 1]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Urutan banner disimpan.',
        ]);
    }

    /**
     * @return array{title: string, description: string|null, starts_on: string|null, ends_on: string|null}
     */
    private function attributes(StoreBannerRequest $request): array
    {
        return [
            'title' => (string) $request->validated('title'),
            'description' => $request->validated('description'),
            'starts_on' => $request->validated('starts_on'),
            'ends_on' => $request->validated('ends_on'),
        ];
    }

    private function storeImage(Banner $banner, StoreBannerRequest $request, BannerImage $images): void
    {
        if (! $request->file('image') instanceof UploadedFile) {
            return;
        }

        $stored = $images->store($request->file('image'), $banner, $banner->image_disk, $banner->image_path);
        $banner->update([
            'image_disk' => $stored['disk'],
            'image_path' => $stored['path'],
        ]);
    }
}
