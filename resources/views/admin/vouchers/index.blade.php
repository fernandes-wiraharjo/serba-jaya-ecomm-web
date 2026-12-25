@extends('layouts.admin-app')

@section('title', 'Voucher')
@section('heading', 'Voucher')

@section('heading-icon')
    <x-icon name="lucide:ticket" width="1.05rem" height="1.05rem" />
@endsection

@section('content')
    <div class="mb-3 flex flex-col gap-2 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between">
        <p>Kelola kode voucher untuk keranjang, produk, ongkir, atau kategori.</p>

        <x-admin.button
            href="{{ route('admin.vouchers.create') }}"
            icon="lucide:plus"
        >
            Tambah voucher
        </x-admin.button>
    </div>

    @unless ($ready)
        <x-admin.alert type="warning">Jalankan migrasi voucher sebelum mengelola voucher.</x-admin.alert>
    @else
        <div class="border border-slate-200 bg-white" x-data="{ open: null }">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-[0.8125rem] [&_td]:border-b [&_td]:border-slate-200 [&_td]:px-3 [&_td]:py-2 [&_td]:align-middle [&_th]:border-b [&_th]:border-slate-200 [&_th]:bg-slate-50 [&_th]:px-3 [&_th]:py-2 [&_th]:font-medium [&_th]:text-slate-500">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Berlaku untuk</th>
                            <th>Nilai</th>
                            <th>Periode</th>
                            <th>Pemakaian</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($vouchers as $voucher)
                            <tr>
                                <td>
                                    <strong class="font-mono">{{ $voucher->code }}</strong>
                                </td>
                                <td>
                                    <span class="inline-flex items-center gap-1.5">
                                        <span>{{ $voucher->apply_to->label() }}</span>
                                        @if (in_array($voucher->apply_to, [\App\Enums\VoucherApplyTo::Items, \App\Enums\VoucherApplyTo::Categories], true))
                                            <button
                                                type="button"
                                                class="inline-flex cursor-pointer text-teal-700 hover:text-teal-900"
                                                aria-label="Lihat daftar {{ $voucher->code }}"
                                                @click="open = {{ \Illuminate\Support\Js::from($voucher->code) }}"
                                            >
                                                <x-icon name="lucide:info" width="1rem" height="1rem" />
                                            </button>
                                        @endif
                                    </span>
                                </td>
                                <td>
                                    @if ($voucher->value_type === \App\Enums\VoucherValueType::Percentage)
                                        {{ $voucher->value }}%
                                        @if ($voucher->max_amount)
                                            <span class="text-slate-500">maks {{ $rupiah($voucher->max_amount) }}</span>
                                        @endif
                                    @else
                                        {{ $rupiah($voucher->value) }}
                                    @endif
                                </td>
                                <td>
                                    @if ($voucher->starts_on || $voucher->ends_on)
                                        {{ $voucher->starts_on?->translatedFormat('j M Y') ?? '—' }}
                                        –
                                        {{ $voucher->ends_on?->translatedFormat('j M Y') ?? '—' }}
                                    @else
                                        Tanpa batas tanggal
                                    @endif
                                </td>
                                <td>
                                    {{ \Illuminate\Support\Number::format($voucher->used_count, locale: 'id') }}
                                    /
                                    {{ $voucher->usage_limit === null ? '∞' : \Illuminate\Support\Number::format($voucher->usage_limit, locale: 'id') }}
                                </td>
                                <td>
                                    <div class="flex flex-wrap justify-end gap-1.5">
                                        <x-admin.button
                                            href="{{ route('admin.vouchers.edit', $voucher) }}"
                                            variant="warning"
                                            icon="lucide:pencil"
                                            icon-width="1rem"
                                            icon-height="1rem"
                                        >
                                            Ubah
                                        </x-admin.button>

                                        <form
                                            method="POST"
                                            action="{{ route('admin.vouchers.destroy', $voucher) }}"
                                            data-confirm
                                            data-confirm-icon="warning"
                                            data-confirm-title="Hapus voucher ini?"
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
                                <td colspan="6" class="px-3 py-4 text-center text-slate-500">Belum ada voucher.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($vouchers->hasPages())
                <div class="border-t border-slate-200 px-4 py-3 [&_a]:rounded-none [&_span]:rounded-none">
                    {{ $vouchers->links() }}
                </div>
            @endif

            @foreach ($vouchers as $voucher)
                @continue(! in_array($voucher->apply_to, [\App\Enums\VoucherApplyTo::Items, \App\Enums\VoucherApplyTo::Categories], true))
                <div
                    class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/45 p-4"
                    x-show="open === {{ \Illuminate\Support\Js::from($voucher->code) }}"
                    x-cloak
                    @click.self="open = null"
                    @keydown.escape.window="open = null"
                >
                    <div class="mt-10 w-full max-w-lg border border-slate-200 bg-white" role="dialog" aria-modal="true" aria-labelledby="voucher-targets-{{ $voucher->code }}">
                        <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-4 py-3">
                            <h2 id="voucher-targets-{{ $voucher->code }}" class="text-base font-semibold">
                                {{ $voucher->apply_to->label() }}
                                <span class="font-mono text-sm text-slate-500">{{ $voucher->code }}</span>
                            </h2>
                            <button type="button" class="text-sm text-slate-500 hover:text-slate-900" @click="open = null">Tutup</button>
                        </div>
                        <div class="max-h-[70vh] overflow-y-auto">
                            @if ($voucher->apply_to === \App\Enums\VoucherApplyTo::Items)
                                @forelse ($voucher->products->sortBy('name') as $product)
                                    <div class="border-b border-slate-200 px-4 py-2.5 text-sm">
                                        <span class="font-mono text-xs text-slate-500">{{ $product->code }}</span>
                                        <span class="mt-0.5 block font-semibold">{{ $product->name }}</span>
                                    </div>
                                @empty
                                    <p class="px-4 py-6 text-center text-sm text-slate-500">Belum ada produk dipilih.</p>
                                @endforelse
                            @else
                                @forelse ($voucher->categories->sortBy(fn ($category) => $groupNames[$category->group_id] ?? $category->group_id) as $category)
                                    <div class="border-b border-slate-200 px-4 py-2.5 text-sm font-semibold">
                                        {{ $groupNames[$category->group_id] ?? 'Kategori '.$category->group_id }}
                                    </div>
                                @empty
                                    <p class="px-4 py-6 text-center text-sm text-slate-500">Belum ada kategori dipilih.</p>
                                @endforelse
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endunless
@endsection
