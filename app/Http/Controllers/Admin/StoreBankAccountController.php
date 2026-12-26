<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBankAccountRequest;
use App\Http\Requests\Admin\UpdateStoreBankAccountRequest;
use App\Models\StoreBankAccount;
use App\Support\StoreBankLogo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class StoreBankAccountController extends Controller
{
    public function create(): View
    {
        $this->authorize('create', StoreBankAccount::class);

        return view('admin.store-bank-accounts.create', [
            'ready' => Schema::hasTable('store_bank_accounts'),
        ]);
    }

    public function store(StoreBankAccountRequest $request, StoreBankLogo $logos): RedirectResponse
    {
        if (! Schema::hasTable('store_bank_accounts')) {
            return redirect()
                ->route('admin.store-bank-accounts.create')
                ->with('error', 'Jalankan migrasi rekening toko sebelum menyimpan.');
        }

        DB::transaction(function () use ($request, $logos): void {
            $account = StoreBankAccount::query()->create([
                ...$this->attributes($request),
                'sort_order' => ((int) StoreBankAccount::query()->max('sort_order')) + 1,
            ]);
            $this->storeLogo($account, $request, $logos);
        });

        return redirect()
            ->route('admin.store.edit')
            ->with('success', 'Rekening toko berhasil ditambahkan.');
    }

    public function edit(StoreBankAccount $storeBankAccount): View
    {
        $this->authorize('update', $storeBankAccount);

        return view('admin.store-bank-accounts.edit', [
            'account' => $storeBankAccount,
        ]);
    }

    public function update(UpdateStoreBankAccountRequest $request, StoreBankAccount $storeBankAccount, StoreBankLogo $logos): RedirectResponse
    {
        DB::transaction(function () use ($request, $storeBankAccount, $logos): void {
            $storeBankAccount->update($this->attributes($request));
            $this->storeLogo($storeBankAccount, $request, $logos);
        });

        return redirect()
            ->route('admin.store.edit')
            ->with('success', 'Rekening toko berhasil diperbarui.');
    }

    public function destroy(StoreBankAccount $storeBankAccount, StoreBankLogo $logos): RedirectResponse
    {
        $this->authorize('delete', $storeBankAccount);

        $logos->delete($storeBankAccount->logo_disk, $storeBankAccount->logo_path);
        $storeBankAccount->delete();

        return redirect()
            ->route('admin.store.edit')
            ->with('success', 'Rekening toko berhasil dihapus.');
    }

    /**
     * @return array{bank_name: string, account_number: string, account_name: string}
     */
    private function attributes(StoreBankAccountRequest $request): array
    {
        return [
            'bank_name' => (string) $request->validated('bank_name'),
            'account_number' => (string) $request->validated('account_number'),
            'account_name' => (string) $request->validated('account_name'),
        ];
    }

    private function storeLogo(StoreBankAccount $account, StoreBankAccountRequest $request, StoreBankLogo $logos): void
    {
        if (! $request->file('logo') instanceof UploadedFile) {
            return;
        }

        $stored = $logos->store($request->file('logo'), $account, $account->logo_disk, $account->logo_path);
        $account->update([
            'logo_disk' => $stored['disk'],
            'logo_path' => $stored['path'],
        ]);
    }
}
