@extends('layouts.admin-app')

@section('title', 'Kategori')
@section('heading', 'Kategori')

@section('heading-icon')
    <x-icon name="lucide:tags" width="1.05rem" height="1.05rem" />
@endsection

@section('content')
    <div class="mb-3">
        <p class="text-sm text-slate-500">Kategori berasal dari grup GF. Gambar di sini yang tampil di toko.</p>
    </div>

    @unless ($catalogReady)
        <x-admin.alert type="warning">Jalankan migrasi produk GF sebelum melihat kategori.</x-admin.alert>
    @endunless

    @unless ($imagesReady)
        <x-admin.alert type="warning">Jalankan migrasi gambar kategori sebelum menyimpan gambar.</x-admin.alert>
    @endunless

    @if ($catalogReady)
        <div class="border border-slate-200 bg-white">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-[0.8125rem] [&_td]:border-b [&_td]:border-slate-200 [&_td]:px-3 [&_td]:py-2 [&_td]:align-middle [&_th]:border-b [&_th]:border-slate-200 [&_th]:bg-slate-50 [&_th]:px-3 [&_th]:py-2 [&_th]:font-medium [&_th]:text-slate-500">
                    <thead>
                        <tr>
                            <th>Gambar</th>
                            <th>Kategori</th>
                            <th>Produk</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($categories as $category)
                            @php($image = $images->get($category->group_id))
                            <tr>
                                <td>
                                    <img
                                        src="{{ $image?->image_url ?? asset('images/product-placeholder.svg') }}"
                                        alt=""
                                        class="size-12 border border-slate-200 bg-slate-100 object-contain"
                                    >
                                </td>
                                <td><strong>{{ $category->group_name }}</strong></td>
                                <td>{{ \Illuminate\Support\Number::format((int) $category->products_count, locale: 'id') }}</td>
                                <td>
                                    <div class="flex justify-end">
                                        <x-admin.button
                                            :href="route('admin.categories.edit', $category->group_id)"
                                            icon="lucide:pencil"
                                            icon-width="1rem"
                                            icon-height="1rem"
                                        >
                                            Ubah
                                        </x-admin.button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-3 py-4 text-center text-slate-500">Belum ada kategori.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
