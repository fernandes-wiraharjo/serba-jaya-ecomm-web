<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateStoreSettingRequest;
use App\Models\StoreSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class StoreSettingController extends Controller
{
    public function edit(): View
    {
        $this->authorize('viewAny', StoreSetting::class);

        $ready = Schema::hasTable('store_settings');

        return view('admin.store.edit', [
            'ready' => $ready,
            'store' => $ready ? StoreSetting::current() : null,
        ]);
    }

    public function update(UpdateStoreSettingRequest $request): RedirectResponse
    {
        if (! Schema::hasTable('store_settings')) {
            return redirect()
                ->route('admin.store.edit')
                ->with('error', 'Jalankan migrasi pengaturan toko sebelum menyimpan.');
        }

        $store = StoreSetting::current();

        if ($store instanceof StoreSetting) {
            $store->update($request->validated());
        } else {
            StoreSetting::query()->create($request->validated());
        }

        return redirect()
            ->route('admin.store.edit')
            ->with('success', 'Pengaturan toko berhasil disimpan.');
    }
}
