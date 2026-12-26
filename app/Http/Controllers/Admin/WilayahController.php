<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateWilayahStatusRequest;
use App\Models\Wilayah;
use App\Support\WilayahSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use InvalidArgumentException;
use RuntimeException;

class WilayahController extends Controller
{
    /**
     * Show the delivery-area tree. Provinces load first; children load on expand.
     */
    public function index(): View
    {
        $this->authorize('viewAny', Wilayah::class);

        $ready = Schema::hasTable('wilayah');

        return view('admin.wilayah.index', [
            'ready' => $ready,
            'provinces' => $ready ? $this->nodes(null) : [],
            'totalCount' => $ready ? Wilayah::query()->count() : 0,
            'activeCount' => $ready ? Wilayah::query()->where('is_active', true)->count() : 0,
        ]);
    }

    /**
     * Return the direct children of one wilayah for the tree.
     */
    public function children(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Wilayah::class);

        if (! Schema::hasTable('wilayah')) {
            abort(404);
        }

        $parent = $request->string('parent')->toString();

        if (preg_match('/^\d{2}(?:\.\d{2}(?:\.\d{2})?)?$/', $parent) !== 1) {
            abort(404);
        }

        if (! Wilayah::query()->whereKey($parent)->exists()) {
            abort(404);
        }

        return response()->json([
            'items' => $this->nodes($parent),
        ]);
    }

    /**
     * Find wilayah by name so the admin can jump to a city or village.
     */
    public function search(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Wilayah::class);

        if (! Schema::hasTable('wilayah')) {
            abort(404);
        }

        $query = trim(str_replace(['%', '_'], '', $request->string('q')->toString()));

        if (mb_strlen($query) < 2) {
            return response()->json(['items' => []]);
        }

        $items = Wilayah::query()
            ->where('nama', 'like', '%'.$query.'%')
            ->orderBy('kode')
            ->limit(30)
            ->get()
            ->map(fn (Wilayah $wilayah): array => $this->node($wilayah))
            ->values()
            ->all();

        return response()->json(['items' => $items]);
    }

    /**
     * Download the wilayah dump again and upsert names without resetting delivery flags.
     */
    public function sync(WilayahSync $sync): RedirectResponse
    {
        $this->authorize('sync', Wilayah::class);

        if (! Schema::hasTable('wilayah')) {
            return redirect()
                ->route('admin.wilayah.index')
                ->with('error', 'Jalankan migrasi wilayah sebelum menyinkronkan.');
        }

        set_time_limit(120);

        try {
            $result = $sync->sync();
        } catch (InvalidArgumentException|RuntimeException $exception) {
            return redirect()
                ->route('admin.wilayah.index')
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.wilayah.index')
            ->with(
                'success',
                "Sinkron wilayah selesai. Baru {$result['created']}, diperbarui {$result['updated']}, tetap {$result['unchanged']}. Status aktif tidak diubah.",
            );
    }

    /**
     * Enable or disable one wilayah and every descendant under it.
     */
    public function update(UpdateWilayahStatusRequest $request): JsonResponse|RedirectResponse
    {
        $wilayah = Wilayah::query()->findOrFail($request->validated('kode'));
        $this->authorize('update', $wilayah);
        $active = $request->boolean('is_active');

        $wilayah->setDeliveryActive($active);

        if ($request->expectsJson()) {
            $fresh = $wilayah->fresh() ?? $wilayah;

            return response()->json([
                'item' => $this->node($fresh),
                'ancestors' => $this->ancestors($fresh),
                'active_count' => Wilayah::query()->where('is_active', true)->count(),
            ]);
        }

        return back()->with('success', $active ? 'Wilayah diaktifkan.' : 'Wilayah dinonaktifkan.');
    }

    /**
     * @return list<array{kode: string, nama: string, parent_kode: string|null, level: int, is_active: bool, has_children: bool, descendant_count: int, active_descendant_count: int}>
     */
    private function ancestors(Wilayah $wilayah): array
    {
        $ancestors = [];
        $parentKode = $wilayah->parent_kode;

        while ($parentKode !== null) {
            $parent = Wilayah::query()->find($parentKode);

            if (! $parent instanceof Wilayah) {
                break;
            }

            $ancestors[] = $this->node($parent);
            $parentKode = $parent->parent_kode;
        }

        return $ancestors;
    }

    /**
     * @return list<array{kode: string, nama: string, parent_kode: string|null, level: int, is_active: bool, has_children: bool, descendant_count: int, active_descendant_count: int}>
     */
    private function nodes(?string $parentKode): array
    {
        return Wilayah::query()
            ->when(
                $parentKode === null,
                fn ($query) => $query->whereNull('parent_kode'),
                fn ($query) => $query->where('parent_kode', $parentKode),
            )
            ->orderBy('kode')
            ->get()
            ->map(fn (Wilayah $wilayah): array => $this->node($wilayah))
            ->values()
            ->all();
    }

    /**
     * @return array{kode: string, nama: string, parent_kode: string|null, level: int, is_active: bool, has_children: bool, descendant_count: int, active_descendant_count: int}
     */
    private function node(Wilayah $wilayah): array
    {
        $descendantCount = Wilayah::query()->where('kode', 'like', $wilayah->kode.'.%')->count();
        $activeDescendantCount = Wilayah::query()
            ->where('kode', 'like', $wilayah->kode.'.%')
            ->where('is_active', true)
            ->count();

        return [
            'kode' => $wilayah->kode,
            'nama' => $wilayah->nama,
            'parent_kode' => $wilayah->parent_kode,
            'level' => $wilayah->level,
            'is_active' => $wilayah->is_active,
            'has_children' => $descendantCount > 0,
            'descendant_count' => $descendantCount,
            'active_descendant_count' => $activeDescendantCount,
        ];
    }
}
