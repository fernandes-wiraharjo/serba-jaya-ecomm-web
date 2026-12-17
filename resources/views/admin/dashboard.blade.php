@extends('layouts.admin-app')

@section('title', 'Dasbor')
@section('heading', 'Dasbor')

@section('heading-icon')
    <x-icon name="lucide:layout-dashboard" width="1.05rem" height="1.05rem" />
@endsection

@section('content')
    @if ($missingProducts->isNotEmpty() || $missingCategories->isNotEmpty())
        @php
            $missingParts = [];

            if ($missingProducts->isNotEmpty()) {
                $missingParts[] = \Illuminate\Support\Number::format($missingProducts->count(), locale: 'id').' produk';
            }

            if ($missingCategories->isNotEmpty()) {
                $missingParts[] = \Illuminate\Support\Number::format($missingCategories->count(), locale: 'id').' kategori';
            }
        @endphp
        <div class="mb-3" x-data="{ open: false }">
            <button
                type="button"
                class="flex w-full items-start gap-2 border border-amber-300 bg-amber-50 p-3 text-left text-sm text-amber-950 hover:bg-amber-100"
                @click="open = true"
            >
                <x-icon name="lucide:triangle-alert" />
                <span>{{ implode(' dan ', $missingParts) }} belum punya foto. Klik untuk melihat daftarnya.</span>
            </button>

            <div
                class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/45 p-4"
                x-show="open"
                x-cloak
                @click.self="open = false"
                @keydown.escape.window="open = false"
            >
                <div class="mt-10 w-full max-w-lg border border-slate-200 bg-white" role="dialog" aria-modal="true" aria-labelledby="missing-photos-title">
                    <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-4 py-3">
                        <h2 id="missing-photos-title" class="text-base font-semibold">Foto yang belum ada</h2>
                        <button type="button" class="text-sm text-slate-500 hover:text-slate-900" @click="open = false">Tutup</button>
                    </div>
                    <div class="max-h-[70vh] overflow-y-auto">
                        @if ($missingProducts->isNotEmpty())
                            <h3 class="border-b border-slate-200 bg-slate-50 px-4 py-2 text-xs font-semibold tracking-wide text-slate-500 uppercase">Produk</h3>
                            <ul>
                                @foreach ($missingProducts as $product)
                                    <li class="border-b border-slate-200">
                                        <a
                                            href="{{ route('admin.products.edit', $product) }}"
                                            target="_blank"
                                            rel="noopener"
                                            class="block px-4 py-2.5 text-sm hover:bg-slate-50"
                                        >
                                            <span class="font-mono text-xs text-slate-500">{{ $product->code }}</span>
                                            <span class="mt-0.5 block font-semibold">{{ $product->name }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        @if ($missingCategories->isNotEmpty())
                            <h3 class="border-b border-slate-200 bg-slate-50 px-4 py-2 text-xs font-semibold tracking-wide text-slate-500 uppercase">Kategori</h3>
                            <ul>
                                @foreach ($missingCategories as $category)
                                    <li class="border-b border-slate-200">
                                        <a
                                            href="{{ route('admin.categories.edit', $category->group_id) }}"
                                            target="_blank"
                                            rel="noopener"
                                            class="block px-4 py-2.5 text-sm font-semibold hover:bg-slate-50"
                                        >
                                            {{ $category->group_name }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="border border-slate-200 bg-white">
        <div class="p-4">
            <h2 class="mb-2 text-xl font-semibold">Selamat datang, {{ auth('admin')->user()->name }}</h2>
            <p class="text-sm leading-6 text-slate-500">
                Akun admin Anda siap. Modul produk, pesanan, dan katalog bisa ditambahkan berikutnya.
            </p>
        </div>
    </div>
@endsection
