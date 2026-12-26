@extends('layouts.admin-app')

@section('title', 'Ongkir')
@section('heading', 'Ongkir')

@section('heading-icon')
    <x-icon name="lucide:truck" width="1.05rem" height="1.05rem" />
@endsection

@section('content')
    <div class="mb-3 flex flex-col gap-2 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between">
        <p>Atur tarif kurir toko berdasarkan jarak. Prioritas dan terjadwal punya harga masing-masing.</p>

        <x-admin.button
            href="{{ route('admin.shipping-rates.create') }}"
            icon="lucide:plus"
        >
            Tambah tarif
        </x-admin.button>
    </div>

    @unless ($ready)
        <x-admin.alert type="warning">Jalankan migrasi ongkir sebelum mengelola tarif.</x-admin.alert>
    @else
        <div class="border border-slate-200 bg-white">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-[0.8125rem] [&_td]:border-b [&_td]:border-slate-200 [&_td]:px-3 [&_td]:py-2 [&_td]:align-middle [&_th]:border-b [&_th]:border-slate-200 [&_th]:bg-slate-50 [&_th]:px-3 [&_th]:py-2 [&_th]:font-medium [&_th]:text-slate-500">
                    <thead>
                        <tr>
                            <th>Jarak</th>
                            <th>Prioritas</th>
                            <th>Terjadwal</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rates as $rate)
                            <tr>
                                <td>
                                    <strong>{{ \Illuminate\Support\Number::format((float) $rate->min_km, locale: 'id') }}–{{ \Illuminate\Support\Number::format((float) $rate->max_km, locale: 'id') }} km</strong>
                                </td>
                                <td>{{ $rupiah($rate->priority_price) }}</td>
                                <td>{{ $rupiah($rate->scheduled_price) }}</td>
                                <td>
                                    <div class="flex flex-wrap justify-end gap-1.5">
                                        <x-admin.button
                                            href="{{ route('admin.shipping-rates.edit', $rate) }}"
                                            variant="warning"
                                            icon="lucide:pencil"
                                            icon-width="1rem"
                                            icon-height="1rem"
                                        >
                                            Ubah
                                        </x-admin.button>

                                        <form
                                            method="POST"
                                            action="{{ route('admin.shipping-rates.destroy', $rate) }}"
                                            data-confirm
                                            data-confirm-icon="warning"
                                            data-confirm-title="Hapus tarif ongkir ini?"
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
                                <td colspan="4" class="px-3 py-4 text-center text-slate-500">Belum ada tarif ongkir.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endunless
@endsection
