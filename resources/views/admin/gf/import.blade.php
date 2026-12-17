@extends('layouts.admin-app')

@section('title', 'Impor dari GF')
@section('heading', 'Impor dari GF')

@section('heading-icon')
    <x-icon name="lucide:file-up" width="1.05rem" height="1.05rem" />
@endsection

@section('content')
    <div class="mb-3 text-sm leading-6 text-slate-500">
        <p>
            @if ($productCount === 1)
                1 produk dari GF.
            @else
                {{ $productCount }} produk dari GF.
            @endif
            GF adalah sumber kebenaran untuk stok. Mengimpor ekspor XML atau Excel memperbarui produk yang cocok dan mengganti satuan, harga, serta promosinya. Produk yang tidak ada di berkas tetap seperti semula.
        </p>
    </div>

    @unless ($catalogReady)
        <x-admin.alert type="warning">Jalankan migrasi GF yang tertunda sebelum mengimpor.</x-admin.alert>
    @endunless

    <div class="max-w-xl border border-slate-200 bg-white">
        <div class="p-4">
            <form
                method="POST"
                action="{{ route('admin.gf.import.store') }}"
                enctype="multipart/form-data"
                data-confirm
                data-confirm-icon="warning"
                data-confirm-title="Impor berkas GF ini?"
                data-confirm-text="Produk yang cocok diperbarui dari berkas, termasuk stok."
                data-confirm-button="Impor"
                data-confirm-cancel="Batal"
            >
                @csrf

                <div class="mb-3">
                    <label for="file" class="mb-1 block text-[0.8125rem] font-medium">Ekspor GF</label>
                    <input
                        id="file"
                        class="w-full border border-slate-300 bg-white px-2.5 py-1.5 text-[0.8125rem] text-slate-900"
                        type="file"
                        name="file"
                        accept=".xml,.xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/xml"
                        required
                    >
                    @error('file')
                        <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <x-admin.button type="submit" icon="lucide:file-up">
                        Impor dari GF
                    </x-admin.button>
                </div>
            </form>
        </div>
    </div>

    @if ($imports !== null)
        <div class="mt-4 border border-slate-200 bg-white">
            <h2 class="px-4 pt-3 text-sm font-semibold">Catatan impor</h2>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-[0.8125rem] [&_td]:border-b [&_td]:border-slate-200 [&_td]:px-3 [&_td]:py-2 [&_th]:border-b [&_th]:border-slate-200 [&_th]:bg-slate-50 [&_th]:px-3 [&_th]:py-2 [&_th]:font-medium [&_th]:text-slate-500">
                    <thead>
                        <tr>
                            <th>Diimpor oleh</th>
                            <th>Waktu</th>
                            <th>Berkas</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($imports as $import)
                            <tr>
                                <td>{{ $import->admin_name }}</td>
                                <td>{{ $import->created_at?->translatedFormat('j M Y H:i') }}</td>
                                <td>{{ $import->filename }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-3 py-4 text-center text-slate-500">Belum ada impor.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($imports->hasPages())
                <div class="border-t border-slate-200 px-4 py-3 [&_a]:rounded-none [&_span]:rounded-none">
                    {{ $imports->links() }}
                </div>
            @endif
        </div>
    @endif
@endsection
