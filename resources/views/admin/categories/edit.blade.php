@extends('layouts.admin-app')

@section('title', 'Ubah kategori')
@section('heading', 'Ubah kategori')

@section('heading-icon')
    <x-icon name="lucide:tags" width="1.05rem" height="1.05rem" />
@endsection

@php
    $control = 'w-full border border-slate-300 bg-white px-2.5 py-1.5 text-[0.8125rem] text-slate-900 outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/20';
    $label = 'mb-1 block text-[0.8125rem] font-medium';
@endphp

@section('content')
    <a href="{{ route('admin.categories.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-900">
        <x-icon name="lucide:arrow-left" width="1rem" height="1rem" />
        <span>Kembali ke kategori</span>
    </a>

    <div class="max-w-3xl border border-slate-200 bg-white">
        <div class="p-4">
            <dl class="mb-4 grid grid-cols-[repeat(auto-fit,minmax(8rem,1fr))] gap-x-4 gap-y-2.5 border border-slate-200 bg-slate-50 p-3 text-sm">
                <div>
                    <dt class="text-xs text-slate-500">Kategori</dt>
                    <dd class="mt-0.5 font-semibold">{{ $category->group_name }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Produk</dt>
                    <dd class="mt-0.5 font-semibold">{{ \Illuminate\Support\Number::format((int) $category->products_count, locale: 'id') }}</dd>
                </div>
            </dl>

            @unless ($imagesReady)
                <x-admin.alert type="warning">Jalankan migrasi gambar kategori sebelum menyimpan gambar.</x-admin.alert>
            @else
                <form method="POST" action="{{ route('admin.categories.update', $category->group_id) }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="image" class="{{ $label }}">Gambar</label>
                        <div class="relative mb-2 aspect-square w-full max-w-48 overflow-hidden border border-slate-200 bg-slate-100">
                            <img
                                src="{{ $image?->image_url ?? asset('images/product-placeholder.svg') }}"
                                alt=""
                                class="absolute inset-0 size-full object-contain"
                            >
                        </div>
                        <input id="image" class="{{ $control }}" type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
                        @error('image')
                            <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                        @if ($image?->image_path)
                            <label class="mt-2 flex items-center gap-1.5 text-[0.8125rem]">
                                <input type="checkbox" name="remove_image" value="1" class="size-auto" @checked(old('remove_image'))>
                                <span>Hapus gambar saat ini</span>
                            </label>
                        @endif
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <x-admin.button type="submit" icon="lucide:check">
                            Simpan
                        </x-admin.button>
                        <a href="{{ route('admin.categories.index') }}" class="text-sm text-slate-500 hover:text-slate-900">Batal</a>
                    </div>
                </form>
            @endunless
        </div>
    </div>
@endsection
