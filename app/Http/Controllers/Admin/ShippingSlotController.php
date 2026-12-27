<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateShippingSettingRequest;
use App\Models\ShippingClosedDate;
use App\Models\ShippingSetting;
use App\Support\ShippingSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ShippingSlotController extends Controller
{
    public function __construct(private ShippingSchedule $schedule) {}

    public function index(): View
    {
        $this->authorize('update', ShippingSetting::class);

        $ready = Schema::hasTable('shipping_settings');
        $closedDatesReady = Schema::hasTable('shipping_closed_dates');

        return view('admin.shipping-slots.index', [
            'ready' => $ready,
            'setting' => $ready ? ShippingSetting::current() : null,
            'deliveryStartsAt' => $ready ? $this->schedule->deliveryStartsAt() : '08:00',
            'deliveryEndsAt' => $ready ? $this->schedule->deliveryEndsAt() : '21:00',
            'closedDatesReady' => $closedDatesReady,
            'closedDates' => $closedDatesReady ? ShippingClosedDate::query()->ordered()->get() : collect(),
            'today' => $this->schedule->today(),
        ]);
    }

    public function updateSetting(UpdateShippingSettingRequest $request): RedirectResponse
    {
        if (! Schema::hasTable('shipping_settings')) {
            return redirect()
                ->route('admin.shipping-slots.index')
                ->with('error', 'Jalankan migrasi jadwal pengiriman sebelum menyimpan.');
        }

        $setting = ShippingSetting::current();

        if ($setting instanceof ShippingSetting) {
            $setting->update($request->settingData());
        } else {
            ShippingSetting::query()->create($request->settingData());
        }

        return redirect()
            ->route('admin.shipping-slots.index')
            ->with('success', 'Pengaturan jadwal pengiriman berhasil disimpan.');
    }
}
