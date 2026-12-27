<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreShippingClosedDateRequest;
use App\Http\Requests\Admin\UpdateShippingClosedDateRequest;
use App\Models\ShippingClosedDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ShippingClosedDateController extends Controller
{
    public function create(): View
    {
        $this->authorize('create', ShippingClosedDate::class);

        return view('admin.shipping-closed-dates.create', [
            'ready' => Schema::hasTable('shipping_closed_dates'),
        ]);
    }

    public function store(StoreShippingClosedDateRequest $request): RedirectResponse
    {
        if (! Schema::hasTable('shipping_closed_dates')) {
            return redirect()
                ->route('admin.shipping-closed-dates.create')
                ->with('error', 'Jalankan migrasi hari tutup sebelum menyimpan.');
        }

        $dates = $request->closedOnDates();
        $reason = $request->reason();

        DB::transaction(function () use ($dates, $reason): void {
            foreach ($dates as $closedOn) {
                ShippingClosedDate::query()->create([
                    'closed_on' => $closedOn,
                    'reason' => $reason,
                ]);
            }
        });

        $count = count($dates);

        return redirect()
            ->route('admin.shipping-slots.index')
            ->with('success', $count === 1
                ? 'Hari tutup berhasil ditambahkan.'
                : $count.' hari tutup berhasil ditambahkan.');
    }

    public function edit(ShippingClosedDate $shippingClosedDate): View
    {
        $this->authorize('update', $shippingClosedDate);

        return view('admin.shipping-closed-dates.edit', [
            'closedDate' => $shippingClosedDate,
        ]);
    }

    public function update(UpdateShippingClosedDateRequest $request, ShippingClosedDate $shippingClosedDate): RedirectResponse
    {
        $shippingClosedDate->update($request->closedDateData());

        return redirect()
            ->route('admin.shipping-slots.index')
            ->with('success', 'Hari tutup berhasil diperbarui.');
    }

    public function destroy(ShippingClosedDate $shippingClosedDate): RedirectResponse
    {
        $this->authorize('delete', $shippingClosedDate);

        $shippingClosedDate->delete();

        return redirect()
            ->route('admin.shipping-slots.index')
            ->with('success', 'Hari tutup berhasil dihapus.');
    }
}
