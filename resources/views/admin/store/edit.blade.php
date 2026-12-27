@extends('layouts.admin-app')

@section('title', 'Pengaturan toko')
@section('heading', 'Pengaturan toko')

@section('heading-icon')
    <x-icon name="lucide:store" width="1.05rem" height="1.05rem" />
@endsection

@section('content')
    @php
        $control = 'w-full border border-slate-300 bg-white px-2.5 py-1.5 text-[0.8125rem] text-slate-900 outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/20';
        $field = $control.' h-[2.125rem]';
        $label = 'mb-1 block text-[0.8125rem] font-medium';
    @endphp

    <div class="grid items-start gap-4 lg:grid-cols-3">
        <div>
            <p class="mb-3 text-sm text-slate-500">Alamat dan titik lokasi toko dipakai untuk ongkir. Rekening toko dipakai untuk pembayaran.</p>

            @unless ($ready)
                <x-admin.alert type="warning">Jalankan migrasi pengaturan toko sebelum menyimpan.</x-admin.alert>
            @else
                <form method="POST" action="{{ route('admin.store.update') }}">
                    @csrf
                    @method('PUT')

                    <section class="border border-slate-200 bg-white p-4">
                        <h2 class="mb-3 text-sm font-semibold">Lokasi toko</h2>

                        <div class="mb-3">
                            <label for="address" class="{{ $label }}">Alamat</label>
                            <textarea id="address" name="address" rows="3" class="{{ $control }}" maxlength="255" required>{{ old('address', $store?->address) }}</textarea>
                            @error('address')
                                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="latitude" class="{{ $label }}">Latitude</label>
                            <input id="latitude" class="{{ $field }}" type="text" inputmode="decimal" name="latitude" value="{{ old('latitude', $store?->latitude) }}" required>
                            @error('latitude')
                                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="longitude" class="{{ $label }}">Longitude</label>
                            <input id="longitude" class="{{ $field }}" type="text" inputmode="decimal" name="longitude" value="{{ old('longitude', $store?->longitude) }}" required>
                            @error('longitude')
                                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                        <p class="mt-2 text-xs text-slate-500">Titik ini dipakai untuk menghitung jarak garis lurus ke alamat pembeli.</p>
                    </section>

                    <div class="mt-3">
                        <x-admin.button type="submit" icon="lucide:check">
                            Simpan
                        </x-admin.button>
                    </div>
                </form>
            @endunless
        </div>

        <div class="lg:col-span-2">
            <div class="mb-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-sm font-semibold">Rekening toko</h2>
                    <p class="mt-1 text-sm text-slate-500">Tambah beberapa rekening. Setiap rekening punya logo bank.</p>
                </div>

                <x-admin.button
                    href="{{ route('admin.store-bank-accounts.create') }}"
                    icon="lucide:plus"
                >
                    Tambah rekening
                </x-admin.button>
            </div>

            @unless ($accountsReady)
                <x-admin.alert type="warning">Jalankan migrasi rekening toko sebelum menambah rekening.</x-admin.alert>
            @else
                <div class="border border-slate-200 bg-white">
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left text-[0.8125rem] [&_td]:border-b [&_td]:border-slate-200 [&_td]:px-3 [&_td]:py-2 [&_td]:align-middle [&_th]:border-b [&_th]:border-slate-200 [&_th]:bg-slate-50 [&_th]:px-3 [&_th]:py-2 [&_th]:font-medium [&_th]:text-slate-500">
                            <thead>
                                <tr>
                                    <th>Logo</th>
                                    <th>Bank</th>
                                    <th>Nomor rekening</th>
                                    <th>Nama pemilik</th>
                                    <th class="text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($accounts as $account)
                                    <tr>
                                        <td>
                                            @if ($account->logo_url)
                                                <img src="{{ $account->logo_url }}" alt="{{ $account->bank_name }}" class="size-12 border border-slate-200 bg-slate-100 object-contain">
                                            @else
                                                <span class="text-slate-400">—</span>
                                            @endif
                                        </td>
                                        <td><strong>{{ $account->bank_name }}</strong></td>
                                        <td>{{ $account->account_number }}</td>
                                        <td>{{ $account->account_name }}</td>
                                        <td>
                                            <div class="flex flex-wrap justify-end gap-1.5">
                                                <x-admin.button
                                                    href="{{ route('admin.store-bank-accounts.edit', $account) }}"
                                                    variant="warning"
                                                    icon="lucide:pencil"
                                                    icon-width="1rem"
                                                    icon-height="1rem"
                                                >
                                                    Ubah
                                                </x-admin.button>

                                                <form
                                                    method="POST"
                                                    action="{{ route('admin.store-bank-accounts.destroy', $account) }}"
                                                    data-confirm
                                                    data-confirm-icon="warning"
                                                    data-confirm-title="Hapus rekening ini?"
                                                    data-confirm-text="Tindakan ini tidak bisa dibatalkan."
                                                    data-confirm-button="Ya, hapus"
                                                    data-confirm-cancel="Batal"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <x-admin.button
                                                        type="submit"
                                                        variant="danger"
                                                        icon="lucide:trash-2"
                                                        icon-width="1rem"
                                                        icon-height="1rem"
                                                    >
                                                        Hapus
                                                    </x-admin.button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-3 py-4 text-center text-slate-500">Belum ada rekening toko.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endunless
        </div>
    </div>
@endsection
