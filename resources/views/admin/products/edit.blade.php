@extends('layouts.admin-app')

@section('title', 'Ubah produk')
@section('heading', 'Ubah produk')

@section('heading-icon')
    <x-icon name="lucide:package" width="1.05rem" height="1.05rem" />
@endsection

@php
    $control = 'w-full border border-slate-300 bg-white px-2.5 py-1.5 text-[0.8125rem] text-slate-900 outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/20';
    $label = 'mb-1 block text-[0.8125rem] font-medium';
@endphp

@section('content')
    <a href="{{ route('admin.products.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-900">
        <x-icon name="lucide:arrow-left" width="1rem" height="1rem" />
        <span>Kembali ke produk</span>
    </a>

    <div class="max-w-3xl border border-slate-200 bg-white">
        <div class="p-4">
            <dl class="mb-4 grid grid-cols-[repeat(auto-fit,minmax(8rem,1fr))] gap-x-4 gap-y-2.5 border border-slate-200 bg-slate-50 p-3 text-sm">
                <div>
                    <dt class="text-xs text-slate-500">Kode</dt>
                    <dd class="mt-0.5 font-mono font-semibold">{{ $product->code }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Nama</dt>
                    <dd class="mt-0.5 font-semibold">{{ $product->name }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Grup GF</dt>
                    <dd class="mt-0.5 font-semibold">{{ $product->group_name !== '' ? $product->group_name : '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Stok</dt>
                    <dd class="mt-0.5 font-semibold">{{ \Illuminate\Support\Number::format($product->stock, locale: 'id') }} {{ $product->base_unit }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Status</dt>
                    <dd class="mt-0.5 font-semibold">
                        @if ($product->status === 'Aktif')
                            <span class="inline-flex items-center gap-1.5 bg-emerald-100 px-1.5 py-0.5 text-xs font-semibold text-emerald-700">
                                <span class="size-1.5 rounded-full bg-current"></span>
                                Aktif
                            </span>
                        @elseif (filled($product->status))
                            <span class="inline-flex items-center gap-1.5 bg-red-50 px-1.5 py-0.5 text-xs font-semibold text-red-700">
                                <span class="size-1.5 rounded-full bg-current"></span>
                                {{ $product->status }}
                            </span>
                        @else
                            —
                        @endif
                    </dd>
                </div>
                <div class="col-span-full">
                    <dt class="text-xs text-slate-500">Harga jual GF</dt>
                    <dd class="mt-0.5 flex flex-wrap gap-x-3 gap-y-1 font-medium">
                        @foreach ($shopPriceLabels as $level => $label)
                            @php($price = $product->salePrices->firstWhere('level', $level))
                            <span>
                                {{ $label }}:
                                @if ($price)
                                    {{ $rupiah($price->amount) }} {{ $price->unit }}
                                @else
                                    —
                                @endif
                            </span>
                        @endforeach
                    </dd>
                </div>
            </dl>

            @unless ($shopReady)
                <x-admin.alert type="warning">Jalankan migrasi toko produk yang tertunda sebelum mengubah detail toko.</x-admin.alert>
            @else
                <p class="mb-3 text-[0.8125rem] text-slate-500">Stok, nama, dan harga jual GF tetap seperti hasil impor. Kolom ini adalah konten toko yang tidak diekspor GF.</p>

                <form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="image" class="{{ $label }}">Gambar</label>
                        <div class="relative mb-2 aspect-square w-40 overflow-hidden border border-slate-200 bg-slate-100">
                            <img
                                src="{{ $product->detail?->image_url ?? asset('images/product-placeholder.svg') }}"
                                alt=""
                                class="absolute inset-0 size-full object-contain"
                            >
                        </div>
                        <input id="image" class="{{ $control }}" type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
                        @error('image')
                            <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                        @if ($product->detail?->image_path)
                            <label class="mt-2 flex items-center gap-1.5 text-[0.8125rem]">
                                <input type="checkbox" name="remove_image" value="1" class="size-auto" @checked(old('remove_image'))>
                                <span>Hapus gambar saat ini</span>
                            </label>
                        @endif
                    </div>

                    <div class="mb-3">
                        <label for="description" class="{{ $label }}">Deskripsi</label>
                        <textarea id="description" name="description" rows="5" class="{{ $control }}">{{ old('description', $product->detail?->description) }}</textarea>
                        @error('description')
                            <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid gap-x-3 sm:grid-cols-3">
                        <div class="mb-3">
                            <label for="category" class="{{ $label }}">Kategori</label>
                            <input id="category" class="{{ $control }}" type="text" name="category" value="{{ old('category', $product->detail?->category) }}" maxlength="100">
                            @error('category')
                                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label for="kind" class="{{ $label }}">Jenis</label>
                            <input id="kind" class="{{ $control }}" type="text" name="kind" value="{{ old('kind', $product->detail?->kind) }}" maxlength="100">
                            @error('kind')
                                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label for="weight" class="{{ $label }}">Berat</label>
                            <input id="weight" class="{{ $control }}" type="text" name="weight" value="{{ old('weight', $product->detail?->weight) }}" maxlength="50" placeholder="5 kg">
                            @error('weight')
                                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3 sm:max-w-xs">
                        <label for="reward_points" class="{{ $label }}">Poin per unit</label>
                        <input id="reward_points" class="{{ $control }}" type="number" name="reward_points" min="0" step="1" value="{{ old('reward_points', $product->detail?->reward_points ?? 0) }}">
                        @error('reward_points')
                            <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <x-admin.button type="submit" icon="lucide:check">
                            Simpan
                        </x-admin.button>
                        <a href="{{ route('admin.products.index') }}" class="text-sm text-slate-500 hover:text-slate-900">Batal</a>
                    </div>
                </form>
            @endunless
        </div>
    </div>
@endsection
