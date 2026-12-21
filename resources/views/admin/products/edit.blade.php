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

    @unless ($shopReady)
        <x-admin.alert type="warning">Jalankan migrasi toko produk yang tertunda sebelum mengubah detail toko.</x-admin.alert>
    @else
        <form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data" class="grid items-start gap-4 lg:grid-cols-2">
            @csrf
            @method('PUT')

            <div class="flex flex-col gap-4">
                <section class="border border-slate-200 bg-white">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-200 p-4">
                        <div class="min-w-0">
                            <p class="font-mono text-xs text-slate-500">{{ $product->code }}</p>
                            <h2 class="mt-1 text-lg font-semibold">{{ $product->name }}</h2>
                            <p class="mt-1 text-sm text-slate-500">Data GF tidak diubah dari halaman ini.</p>
                        </div>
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
                        @endif
                    </div>

                    <dl class="grid gap-px bg-slate-200 sm:grid-cols-3">
                        <div class="bg-white p-4">
                            <dt class="text-xs text-slate-500">Kategori</dt>
                            <dd class="mt-1 text-sm font-semibold">{{ $product->group_name !== '' ? $product->group_name : '—' }}</dd>
                        </div>
                        <div class="bg-white p-4">
                            <dt class="text-xs text-slate-500">Stok</dt>
                            <dd class="mt-1 text-sm font-semibold">{{ \Illuminate\Support\Number::format($product->stock, locale: 'id') }} {{ $product->base_unit }}</dd>
                        </div>
                        <div class="bg-white p-4">
                            <dt class="text-xs text-slate-500">Poin</dt>
                            <dd class="mt-1 text-sm font-semibold">{{ $rewardPoints }} poin</dd>
                            <dd class="mt-1 text-xs text-slate-500">tiap Rp {{ \Illuminate\Support\Number::format(\App\Support\RewardPoints::RUPIAH_PER_POINT, locale: 'id') }} harga satuan</dd>
                        </div>
                    </dl>
                </section>

                <section class="flex flex-col gap-3">
                    <p class="text-xs leading-5 text-slate-500">Kosongkan harga promo untuk mengembalikan harga normal. Kosongkan kedua tanggal agar promo berlaku sampai dikembalikan. Isi keduanya untuk membatasi tanggal.</p>

                    @unless ($promosReady)
                        <x-admin.alert type="warning">Jalankan migrasi harga promo sebelum mengatur promo.</x-admin.alert>
                    @endunless

                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ($shopPriceLabels as $level => $priceLabel)
                            @php($price = $product->salePrices->firstWhere('level', $level))
                            @php($promo = $promosReady ? $product->promoPrices->firstWhere('level', $level) : null)
                            <div class="border border-slate-200 bg-white p-4">
                                <h2 class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{{ $priceLabel }}</h2>
                                @if ($price && $promo?->isActive())
                                    <p class="mt-2 text-sm text-slate-400 line-through">{{ $rupiah($price->amount) }}/{{ $price->unit }}</p>
                                    <p class="text-lg font-semibold">{{ $rupiah($promo->amount) }}/{{ $price->unit }}</p>
                                    <p class="mt-1 text-xs text-emerald-700">Harga promo sedang berlaku.</p>
                                @elseif ($price)
                                    <p class="mt-2 text-lg font-semibold">{{ $rupiah($price->amount) }}/{{ $price->unit }}</p>
                                    <p class="mt-1 text-xs text-slate-500">Harga GF, tanpa promo.</p>
                                @else
                                    <p class="mt-2 text-lg font-semibold">—</p>
                                @endif

                                @if ($promosReady)
                                    <div class="mt-4 border-t border-slate-200 pt-4">
                                        <label for="promo-amount-{{ $level }}" class="{{ $label }}">Harga promo</label>
                                        <input id="promo-amount-{{ $level }}" class="{{ $control }}" type="number" name="promos[{{ $level }}][amount]" min="0" step="1" value="{{ old('promos.'.$level.'.amount', $promo?->amount) }}" placeholder="Kosongkan untuk harga normal">
                                        @error('promos.'.$level.'.amount')
                                            <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                                        @enderror
                                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                            <div>
                                                <label for="promo-starts-{{ $level }}" class="{{ $label }}">Mulai</label>
                                                <input id="promo-starts-{{ $level }}" class="{{ $control }}" type="date" name="promos[{{ $level }}][starts_on]" value="{{ old('promos.'.$level.'.starts_on', $promo?->starts_on?->toDateString()) }}">
                                                @error('promos.'.$level.'.starts_on')
                                                    <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                                                @enderror
                                            </div>
                                            <div>
                                                <label for="promo-ends-{{ $level }}" class="{{ $label }}">Selesai</label>
                                                <input id="promo-ends-{{ $level }}" class="{{ $control }}" type="date" name="promos[{{ $level }}][ends_on]" value="{{ old('promos.'.$level.'.ends_on', $promo?->ends_on?->toDateString()) }}">
                                                @error('promos.'.$level.'.ends_on')
                                                    <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>
            </div>

            <section class="border border-slate-200 bg-white p-4">
                <h2 class="text-sm font-semibold">Konten toko</h2>
                <p class="mt-1 text-xs leading-5 text-slate-500">Gambar, deskripsi, dan berat hanya tersimpan di toko.</p>

                <div class="mt-3">
                    <label for="image" class="{{ $label }}">Gambar</label>
                    <div class="relative h-32 overflow-hidden border border-slate-200 bg-slate-100">
                        <img
                            src="{{ $product->detail?->image_url ?? asset('images/product-placeholder.svg') }}"
                            alt=""
                            class="absolute inset-0 size-full object-contain"
                        >
                    </div>
                    <input id="image" class="{{ $control }} mt-2" type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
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

                <div class="mt-3">
                    <label for="description" class="{{ $label }}">Deskripsi</label>
                    <textarea id="description" name="description" rows="6" class="{{ $control }}">{{ old('description', $product->detail?->description) }}</textarea>
                    <p class="mt-1 text-xs text-slate-500">Judul, tebal, miring, garis bawah, dan daftar. Gambar, video, tautan, dan jenis huruf tidak disimpan.</p>
                    @error('description')
                        <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>
                <div class="mt-3">
                    <label for="weight" class="{{ $label }}">Berat</label>
                    <input id="weight" class="{{ $control }}" type="text" name="weight" value="{{ old('weight', $product->detail?->weight) }}" maxlength="50" placeholder="5 kg">
                    @error('weight')
                        <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>

            </section>

            <div class="flex flex-wrap items-center gap-2 lg:col-span-2">
                <x-admin.button type="submit" icon="lucide:check">
                    Simpan
                </x-admin.button>
                <a href="{{ route('admin.products.index') }}" class="text-sm text-slate-500 hover:text-slate-900">Batal</a>
            </div>
        </form>
    @endunless
@endsection

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.css">
@endpush

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.js"></script>
    <script>
        $('#description').summernote({
            height: 180,
            toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'italic', 'underline', 'clear']],
                ['para', ['ul', 'ol']],
            ],
            styleTags: ['p', 'h2', 'h3', 'h4'],
            disableDragAndDrop: true,
            shortcuts: false,
        });
    </script>
@endpush
