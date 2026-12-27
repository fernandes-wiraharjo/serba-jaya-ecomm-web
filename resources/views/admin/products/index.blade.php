@extends('layouts.admin-app')

@section('title', 'Produk')
@section('heading', 'Produk')

@section('heading-icon')
    <x-icon name="lucide:package" width="1.05rem" height="1.05rem" />
@endsection

@section('content')
    <div class="mb-3">
        <p class="text-sm text-slate-500">Stok dan harga jual berasal dari GF. Harga satuan memakai tingkat 1, harga grosir memakai tingkat 2. Harga promo menimpa harga GF selama berlaku, dan harga normal dicoret.</p>
    </div>

    @if ($catalogReady)
        <form method="GET" action="{{ route('admin.products.index') }}" class="mb-3 flex flex-wrap items-center gap-2">
            <label for="q" class="sr-only">Cari produk</label>
            <input
                id="q"
                name="q"
                type="search"
                value="{{ $search }}"
                maxlength="100"
                placeholder="Cari kode, nama, atau kategori"
                class="min-w-0 flex-1 border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/20 sm:max-w-md"
            >
            <x-admin.button type="submit" icon="lucide:search">Cari</x-admin.button>
            @if ($search !== '')
                <a href="{{ route('admin.products.index') }}" class="text-sm text-slate-500 hover:text-slate-900">Atur ulang</a>
            @endif
        </form>
    @endif

    @unless ($catalogReady)
        <x-admin.alert type="warning">Jalankan migrasi produk GF sebelum melihat produk.</x-admin.alert>
    @endunless

    @if ($products)
        <div class="border border-slate-200 bg-white">
            <div class="grid grid-cols-2 gap-3.5 p-3.5 md:grid-cols-5">
                @forelse ($products as $product)
                    @php
                        $imageUrl = ($product->relationLoaded('detail') && $product->detail?->image_url)
                            ? $product->detail->image_url
                            : asset('images/product-placeholder.svg');
                    @endphp
                    <article class="flex min-w-0 flex-col border border-slate-200 bg-white">
                        <div class="relative aspect-square overflow-hidden border-b border-slate-200 bg-slate-100">
                            <img src="{{ $imageUrl }}" alt="" class="absolute inset-0 size-full object-contain">
                            @if ($product->status === 'Aktif')
                                <span class="absolute top-2 left-2 inline-flex items-center gap-1.5 bg-emerald-100 px-1.5 py-0.5 text-xs font-semibold text-emerald-700">
                                    <span class="size-1.5 rounded-full bg-current"></span>
                                    Aktif
                                </span>
                            @elseif (filled($product->status))
                                <span class="absolute top-2 left-2 inline-flex items-center gap-1.5 bg-red-50 px-1.5 py-0.5 text-xs font-semibold text-red-700">
                                    <span class="size-1.5 rounded-full bg-current"></span>
                                    {{ $product->status }}
                                </span>
                            @endif
                        </div>
                        <div class="flex min-w-0 flex-1 flex-col gap-1.5 p-3">
                            <p class="font-mono text-sm font-medium text-slate-700"><span class="mr-1 font-sans text-[0.68rem] font-semibold tracking-wide text-slate-500 uppercase">Kode</span>{{ $product->code }}</p>
                            <h2 class="min-w-0 truncate text-sm leading-tight font-semibold" title="{{ $product->name }}">{{ $product->name }}</h2>
                            <dl class="mt-0.5 grid gap-0.5">
                                @if ($product->group_name !== '')
                                    <div class="grid grid-cols-[4.75rem_minmax(0,1fr)] items-baseline gap-1.5">
                                        <dt class="text-[0.68rem] font-semibold tracking-wide text-slate-500 uppercase">Kategori</dt>
                                        <dd class="min-w-0 truncate text-xs font-semibold" title="{{ $product->group_name }}">{{ $product->group_name }}</dd>
                                    </div>
                                @endif
                                <div class="grid grid-cols-[4.75rem_minmax(0,1fr)] items-baseline gap-1.5">
                                    <dt class="text-[0.68rem] font-semibold tracking-wide text-slate-500 uppercase">Stok</dt>
                                    <dd class="text-xs font-semibold">{{ \Illuminate\Support\Number::format($product->stock, locale: 'id') }} {{ $product->base_unit }}</dd>
                                </div>
                            </dl>
                            <ul>
                                @foreach ($shopPriceLabels as $level => $label)
                                    @php($price = $product->salePrices->firstWhere('level', $level))
                                    @php($promo = $promosReady ? $product->promoPrices->firstWhere('level', $level) : null)
                                    <li class="grid gap-0.5 border-t border-slate-200 py-1.5 text-xs">
                                        <span>{{ $label }}</span>
                                        <span class="flex min-w-0 flex-wrap items-baseline gap-x-1.5 gap-y-0.5 font-semibold">
                                            @if ($price && $promo?->isActive())
                                                <span>{{ $rupiah($promo->amount) }}<span class="font-medium text-slate-500">/{{ $price->unit }}</span></span>
                                                <span class="font-normal text-slate-400 line-through">{{ $rupiah($price->amount) }}</span>
                                            @elseif ($price)
                                                <span>{{ $rupiah($price->amount) }}<span class="font-medium text-slate-500">/{{ $price->unit }}</span></span>
                                            @else
                                                —
                                            @endif
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                            <x-admin.button :href="route('admin.products.edit', $product)" icon="lucide:pencil" block class="mt-auto">
                                Ubah
                            </x-admin.button>
                        </div>
                    </article>
                @empty
                    <p class="col-span-full px-3 py-4 text-center text-slate-500">
                        {{ $search !== '' ? 'Tidak ada produk yang cocok dengan pencarian.' : 'Belum ada produk.' }}
                    </p>
                @endforelse
            </div>

            @if ($products->hasPages())
                <div class="border-t border-slate-200 px-4 py-3 [&_a]:rounded-none [&_span]:rounded-none">
                    {{ $products->links() }}
                </div>
            @endif
        </div>
    @endif
@endsection
