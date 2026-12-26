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

    <p class="mb-3 text-sm text-slate-500">Alamat, titik lokasi, dan rekening toko dipakai untuk ongkir dan pembayaran.</p>

    @unless ($ready)
        <x-admin.alert type="warning">Jalankan migrasi pengaturan toko sebelum menyimpan.</x-admin.alert>
    @else
        <form method="POST" action="{{ route('admin.store.update') }}">
            @csrf
            @method('PUT')

            <div class="grid items-start gap-4 lg:grid-cols-2">
                <section class="border border-slate-200 bg-white p-4">
                    <h2 class="mb-3 text-sm font-semibold">Lokasi toko</h2>

                    <div class="mb-3">
                        <label for="address" class="{{ $label }}">Alamat</label>
                        <textarea id="address" name="address" rows="3" class="{{ $control }}" maxlength="255" required>{{ old('address', $store?->address) }}</textarea>
                        @error('address')
                            <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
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
                    </div>
                    <p class="mt-2 text-xs text-slate-500">Titik ini dipakai untuk menghitung jarak garis lurus ke alamat pembeli.</p>
                </section>

                <section class="border border-slate-200 bg-white p-4">
                    <h2 class="mb-3 text-sm font-semibold">Rekening toko</h2>

                    <div class="mb-3">
                        <label for="bank_name" class="{{ $label }}">Nama bank</label>
                        <input id="bank_name" class="{{ $field }}" type="text" name="bank_name" value="{{ old('bank_name', $store?->bank_name) }}" maxlength="100" required>
                        @error('bank_name')
                            <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="bank_account_number" class="{{ $label }}">Nomor rekening</label>
                        <input id="bank_account_number" class="{{ $field }}" type="text" inputmode="numeric" name="bank_account_number" value="{{ old('bank_account_number', $store?->bank_account_number) }}" maxlength="50" required>
                        @error('bank_account_number')
                            <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="bank_account_name" class="{{ $label }}">Nama pemilik rekening</label>
                        <input id="bank_account_name" class="{{ $field }}" type="text" name="bank_account_name" value="{{ old('bank_account_name', $store?->bank_account_name) }}" maxlength="255" required>
                        @error('bank_account_name')
                            <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                </section>
            </div>

            <div class="mt-3">
                <x-admin.button type="submit" icon="lucide:check">
                    Simpan
                </x-admin.button>
            </div>
        </form>
    @endunless
@endsection
