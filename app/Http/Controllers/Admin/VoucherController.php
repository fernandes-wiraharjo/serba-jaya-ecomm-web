<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VoucherApplyTo;
use App\Enums\VoucherValueType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreVoucherRequest;
use App\Http\Requests\Admin\UpdateVoucherRequest;
use App\Models\GfProduct;
use App\Models\Voucher;
use App\Support\VoucherCode;
use App\Support\VoucherImage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Number;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Voucher::class);

        $ready = Schema::hasTable('vouchers');
        $vouchers = $ready
            ? Voucher::query()->with(['products', 'categories'])->latest()->paginate(10)
            : null;

        return view('admin.vouchers.index', [
            'ready' => $ready,
            'vouchers' => $vouchers,
            'groupNames' => $this->groupNames($vouchers),
            'rupiah' => fn (int $amount): string => 'Rp '.Number::format($amount, locale: 'id'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Voucher::class);

        return view('admin.vouchers.create', $this->formData());
    }

    public function store(StoreVoucherRequest $request, VoucherImage $images): RedirectResponse
    {
        if (! Schema::hasTable('vouchers')) {
            return redirect()
                ->route('admin.vouchers.create')
                ->with('error', 'Jalankan migrasi voucher sebelum menyimpan.');
        }

        $voucher = DB::transaction(function () use ($request, $images): Voucher {
            $voucher = Voucher::query()->create($this->attributes($request, includeCode: true));
            $this->syncTargets($voucher, $request);
            $this->storeImage($voucher, $request, $images);

            return $voucher;
        });

        return redirect()
            ->route('admin.vouchers.edit', $voucher)
            ->with('success', 'Voucher berhasil dibuat.');
    }

    public function edit(Voucher $voucher): View
    {
        $this->authorize('update', $voucher);

        $voucher->load(['products', 'categories']);

        return view('admin.vouchers.edit', [
            ...$this->formData(),
            'voucher' => $voucher,
        ]);
    }

    public function update(UpdateVoucherRequest $request, Voucher $voucher, VoucherImage $images): RedirectResponse
    {
        DB::transaction(function () use ($request, $voucher, $images): void {
            $voucher->update($this->attributes($request, includeCode: false));
            $this->syncTargets($voucher, $request);
            $this->storeImage($voucher, $request, $images);
        });

        return redirect()
            ->route('admin.vouchers.edit', $voucher)
            ->with('success', 'Voucher berhasil diperbarui.');
    }

    public function destroy(Voucher $voucher, VoucherImage $images): RedirectResponse
    {
        $this->authorize('delete', $voucher);

        $images->delete($voucher->image_disk, $voucher->image_path);
        $voucher->delete();

        return redirect()
            ->route('admin.vouchers.index')
            ->with('success', 'Voucher berhasil dihapus.');
    }

    /**
     * @param  LengthAwarePaginator<int, Voucher>|null  $vouchers
     * @return SupportCollection<int, string>
     */
    private function groupNames(?LengthAwarePaginator $vouchers): SupportCollection
    {
        if ($vouchers === null || ! Schema::hasTable('gf_products')) {
            return new SupportCollection;
        }

        $groupIds = $vouchers->getCollection()
            ->flatMap(fn (Voucher $voucher): array => $voucher->categories->pluck('group_id')->all())
            ->unique()
            ->values();

        if ($groupIds->isEmpty()) {
            return new SupportCollection;
        }

        return GfProduct::query()
            ->whereIn('group_id', $groupIds)
            ->where('group_name', '!=', '')
            ->distinct()
            ->orderBy('group_name')
            ->pluck('group_name', 'group_id');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(): array
    {
        $catalogReady = Schema::hasTable('gf_products');

        /** @var Collection<int, GfProduct> $products */
        $products = new Collection;
        /** @var Collection<int, GfProduct> $categories */
        $categories = new Collection;

        if ($catalogReady) {
            $products = GfProduct::query()
                ->orderBy('name')
                ->get(['id', 'code', 'name', 'group_name']);

            $categories = GfProduct::query()
                ->select('group_id', 'group_name')
                ->where('group_name', '!=', '')
                ->groupBy('group_id', 'group_name')
                ->orderBy('group_name')
                ->get();
        }

        return [
            'ready' => Schema::hasTable('vouchers'),
            'catalogReady' => $catalogReady,
            'generatedCode' => Schema::hasTable('vouchers') ? VoucherCode::generate() : '',
            'applyToOptions' => VoucherApplyTo::cases(),
            'valueTypeOptions' => VoucherValueType::cases(),
            'products' => $products->map(fn (GfProduct $product): array => [
                'id' => $product->id,
                'code' => $product->code,
                'name' => $product->name,
                'group_name' => $product->group_name,
            ])->values(),
            'categories' => $categories->map(fn (GfProduct $category): array => [
                'id' => $category->group_id,
                'name' => $category->group_name,
            ])->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(StoreVoucherRequest $request, bool $includeCode): array
    {
        $valueType = VoucherValueType::from((string) $request->validated('value_type'));

        $attributes = [
            'description' => $request->validated('description'),
            'apply_to' => $request->validated('apply_to'),
            'value_type' => $valueType->value,
            'value' => $request->validated('value'),
            'max_amount' => $valueType === VoucherValueType::Percentage ? $request->validated('max_amount') : null,
            'min_purchase' => $request->validated('min_purchase'),
            'min_shipping_cost' => $request->validated('min_shipping_cost'),
            'starts_on' => $request->validated('starts_on'),
            'ends_on' => $request->validated('ends_on'),
            'usage_limit' => $request->validated('usage_limit'),
        ];

        if ($includeCode) {
            $attributes['code'] = $request->validated('code');
        }

        return $attributes;
    }

    private function syncTargets(Voucher $voucher, StoreVoucherRequest $request): void
    {
        $applyTo = VoucherApplyTo::from((string) $request->validated('apply_to'));

        $productIds = $applyTo === VoucherApplyTo::Items
            ? array_values(array_unique(array_map('intval', $request->validated('product_ids') ?? [])))
            : [];
        $groupIds = $applyTo === VoucherApplyTo::Categories
            ? array_values(array_unique(array_map('intval', $request->validated('group_ids') ?? [])))
            : [];

        $voucher->products()->sync($productIds);
        $voucher->categories()->delete();

        foreach ($groupIds as $groupId) {
            $voucher->categories()->create(['group_id' => $groupId]);
        }
    }

    private function storeImage(Voucher $voucher, StoreVoucherRequest $request, VoucherImage $images): void
    {
        if ($request->file('image') instanceof UploadedFile) {
            $stored = $images->store($request->file('image'), $voucher, $voucher->image_disk, $voucher->image_path);
            $voucher->update([
                'image_disk' => $stored['disk'],
                'image_path' => $stored['path'],
            ]);

            return;
        }

        if ($request->boolean('remove_image')) {
            $images->delete($voucher->image_disk, $voucher->image_path);
            $voucher->update([
                'image_disk' => null,
                'image_path' => null,
            ]);
        }
    }
}
