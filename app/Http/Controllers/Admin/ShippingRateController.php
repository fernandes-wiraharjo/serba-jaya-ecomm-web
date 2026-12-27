<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreShippingRateRequest;
use App\Http\Requests\Admin\UpdateShippingRateRequest;
use App\Models\ShippingRate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Number;
use Illuminate\View\View;

class ShippingRateController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', ShippingRate::class);

        $ready = Schema::hasTable('shipping_rates');

        return view('admin.shipping-rates.index', [
            'ready' => $ready,
            'rates' => $ready ? ShippingRate::query()->ordered()->get() : collect(),
            'rupiah' => fn (int $amount): string => 'Rp '.Number::format($amount, locale: 'id'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', ShippingRate::class);

        return view('admin.shipping-rates.create', [
            'ready' => Schema::hasTable('shipping_rates'),
        ]);
    }

    public function store(StoreShippingRateRequest $request): RedirectResponse
    {
        if (! Schema::hasTable('shipping_rates')) {
            return redirect()
                ->route('admin.shipping-rates.create')
                ->with('error', 'Jalankan migrasi ongkir sebelum menyimpan.');
        }

        ShippingRate::query()->create($request->validated());

        return redirect()
            ->route('admin.shipping-rates.index')
            ->with('success', 'Tarif ongkir berhasil dibuat.');
    }

    public function edit(ShippingRate $shippingRate): View
    {
        $this->authorize('update', $shippingRate);

        return view('admin.shipping-rates.edit', [
            'rate' => $shippingRate,
        ]);
    }

    public function update(UpdateShippingRateRequest $request, ShippingRate $shippingRate): RedirectResponse
    {
        $shippingRate->update($request->validated());

        return redirect()
            ->route('admin.shipping-rates.index')
            ->with('success', 'Tarif ongkir berhasil diperbarui.');
    }

    public function destroy(ShippingRate $shippingRate): RedirectResponse
    {
        $this->authorize('delete', $shippingRate);

        $shippingRate->delete();

        return redirect()
            ->route('admin.shipping-rates.index')
            ->with('success', 'Tarif ongkir berhasil dihapus.');
    }
}
