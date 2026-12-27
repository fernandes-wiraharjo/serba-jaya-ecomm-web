@extends('layouts.admin-app')

@section('title', 'Jadwal pengiriman')
@section('heading', 'Jadwal pengiriman')

@section('heading-icon')
    <x-icon name="lucide:calendar-clock" width="1.05rem" height="1.05rem" />
@endsection

@section('content')
    @php
        $control = 'w-full border border-slate-300 bg-white px-2.5 py-1.5 text-[0.8125rem] text-slate-900 outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/20';
        $field = $control.' h-[2.125rem]';
        $label = 'mb-1 block text-[0.8125rem] font-medium';
    @endphp

    <p class="mb-3 text-sm text-slate-500">Slot jam dibuat otomatis setiap jam dari jam mulai sampai jam selesai. Slot penuh tetap tampil di aplikasi, tetapi tidak bisa dipilih. Hari tutup menonaktifkan semua slot hari itu dan juga pengiriman prioritas jika hari itu adalah hari ini.</p>

    <div class="grid items-start gap-4 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <div class="mb-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-sm font-semibold">Hari libur</h2>
                    <p class="mt-1 text-sm text-slate-500">Pembeli tetap melihat tanggal itu, tetapi tidak bisa memilih slot maupun prioritas.</p>
                </div>
                @if ($closedDatesReady)
                    <x-admin.button href="{{ route('admin.shipping-closed-dates.create') }}" icon="lucide:plus">Tambah hari tutup</x-admin.button>
                @endif
            </div>

            @unless ($closedDatesReady)
                <x-admin.alert type="warning">Jalankan migrasi hari tutup sebelum mengelola tanggal libur.</x-admin.alert>
            @else
                <div class="border border-slate-200 bg-white">
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left text-[0.8125rem] [&_td]:border-b [&_td]:border-slate-200 [&_td]:px-3 [&_td]:py-2 [&_td]:align-middle [&_th]:border-b [&_th]:border-slate-200 [&_th]:bg-slate-50 [&_th]:px-3 [&_th]:py-2 [&_th]:font-medium [&_th]:text-slate-500">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Keterangan</th>
                                    <th>Status</th>
                                    <th class="text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($closedDates as $closedDate)
                                    @php
                                        $status = $closedDate->statusOn($today);
                                    @endphp
                                    <tr>
                                        <td><strong>{{ $closedDate->closed_on?->translatedFormat('j M Y') }}</strong></td>
                                        <td>{{ $closedDate->reason ?: '—' }}</td>
                                        <td>
                                            <span @class([
                                                'inline-flex items-center gap-1.5 px-1.5 py-0.5 text-xs font-semibold',
                                                'bg-amber-50 text-amber-800' => $status === 'upcoming',
                                                'bg-emerald-100 text-emerald-700' => $status === 'active',
                                                'bg-slate-100 text-slate-600' => $status === 'ended',
                                            ])>
                                                <span class="size-1.5 rounded-full bg-current"></span>
                                                {{ $closedDate->statusLabel($today) }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="flex flex-wrap justify-end gap-1.5">
                                                <x-admin.button
                                                    href="{{ route('admin.shipping-closed-dates.edit', $closedDate) }}"
                                                    variant="warning"
                                                    icon="lucide:pencil"
                                                    icon-width="1rem"
                                                    icon-height="1rem"
                                                >
                                                    Ubah
                                                </x-admin.button>
                                                <form
                                                    method="POST"
                                                    action="{{ route('admin.shipping-closed-dates.destroy', $closedDate) }}"
                                                    data-confirm
                                                    data-confirm-icon="warning"
                                                    data-confirm-title="Hapus hari tutup ini?"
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
                                        <td colspan="4" class="px-3 py-4 text-center text-slate-500">Belum ada hari tutup.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endunless
        </div>

        <div>
            @unless ($ready)
                <x-admin.alert type="warning">Jalankan migrasi jadwal pengiriman sebelum mengelola jadwal.</x-admin.alert>
            @else
                <form method="POST" action="{{ route('admin.shipping-slots.settings') }}">
                    @csrf
                    @method('PUT')
                    <section class="border border-slate-200 bg-white p-4">
                        <h2 class="mb-3 text-sm font-semibold">Jam dan kapasitas pengiriman</h2>
                        <div class="mb-3">
                            <label for="delivery_starts_at" class="{{ $label }}">Jam mulai</label>
                            <input id="delivery_starts_at" class="{{ $field }}" type="time" name="delivery_starts_at" value="{{ old('delivery_starts_at', $deliveryStartsAt) }}" required>
                            @error('delivery_starts_at')
                                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label for="delivery_ends_at" class="{{ $label }}">Jam selesai</label>
                            <input id="delivery_ends_at" class="{{ $field }}" type="time" name="delivery_ends_at" value="{{ old('delivery_ends_at', $deliveryEndsAt) }}" required>
                            @error('delivery_ends_at')
                                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="slot_capacity" class="{{ $label }}">Jumlah pengiriman per slot</label>
                            <input id="slot_capacity" class="{{ $field }}" type="number" min="1" max="999" name="slot_capacity" value="{{ old('slot_capacity', $setting?->slot_capacity ?? 5) }}" required>
                            @error('slot_capacity')
                                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                        <p class="mt-2 text-xs text-slate-500">Default 08.00–21.00 dan 5 pengiriman per slot. Jika slot sudah penuh, pembeli tetap melihat jam itu tetapi tidak bisa memilihnya.</p>
                    </section>
                    <div class="mt-3">
                        <x-admin.button type="submit" icon="lucide:check">Simpan pengaturan</x-admin.button>
                    </div>
                </form>
            @endunless
        </div>
    </div>
@endsection
