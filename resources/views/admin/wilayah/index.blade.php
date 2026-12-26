@extends('layouts.admin-app')

@section('title', 'Wilayah pengantaran')
@section('heading', 'Wilayah pengantaran')

@section('heading-icon')
    <x-icon name="lucide:map-pinned" width="1.05rem" height="1.05rem" />
@endsection

@section('content')
    <div class="mb-3 flex flex-col gap-2 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between">
        <p>Aktifkan wilayah yang bisa menerima pengantaran. Semua wilayah baru nonaktif sampai dicentang. Mencentang kota atau kabupaten ikut mencentang kecamatan dan kelurahan di bawahnya, tanpa mencentang seluruh provinsi.</p>

        @if ($ready)
            <form
                method="POST"
                action="{{ route('admin.wilayah.sync') }}"
                data-confirm
                data-confirm-icon="warning"
                data-confirm-title="Sinkronkan data wilayah?"
                data-confirm-text="Nama wilayah diperbarui dari sumber terbaru. Status aktif yang sudah diatur tetap sama. Wilayah baru masuk dalam keadaan nonaktif."
                data-confirm-button="Sinkronkan"
                data-confirm-cancel="Batal"
            >
                @csrf
                <x-admin.button type="submit" icon="lucide:refresh-cw">
                    Sinkronkan wilayah
                </x-admin.button>
            </form>
        @endif
    </div>

    @unless ($ready)
        <x-admin.alert type="warning">Jalankan migrasi wilayah sebelum mengelola wilayah pengantaran.</x-admin.alert>
    @else
        <div
            class="border border-slate-200 bg-white"
            x-data="wilayahTree({
                provinces: {{ \Illuminate\Support\Js::from($provinces) }},
                childrenUrl: {{ \Illuminate\Support\Js::from(route('admin.wilayah.children')) }},
                searchUrl: {{ \Illuminate\Support\Js::from(route('admin.wilayah.search')) }},
                updateUrl: {{ \Illuminate\Support\Js::from(route('admin.wilayah.update')) }},
                csrf: {{ \Illuminate\Support\Js::from(csrf_token()) }},
                activeCount: {{ $activeCount }},
                totalCount: {{ $totalCount }},
            })"
        >
            <div class="flex flex-col gap-2 border-b border-slate-200 p-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-[0.8125rem] text-slate-500">
                    <span x-text="activeCount"></span> aktif dari <span x-text="totalCount"></span> wilayah.
                </p>
                <label class="block sm:w-72">
                    <span class="sr-only">Cari wilayah</span>
                    <input
                        type="search"
                        class="w-full border border-slate-300 bg-white px-2.5 py-1.5 text-[0.8125rem] text-slate-900"
                        placeholder="Cari kota, kecamatan, atau kelurahan"
                        x-model="query"
                        @input.debounce.300ms="search()"
                    >
                </label>
            </div>

            <div class="p-3" x-show="query.trim().length >= 2" x-cloak>
                <p class="mb-2 text-[0.8125rem] text-slate-500" x-show="searching">Mencari…</p>
                <p class="text-[0.8125rem] text-slate-500" x-show="!searching && results.length === 0">Tidak ada wilayah yang cocok.</p>
                <ul class="flex flex-col gap-1">
                    <template x-for="item in results" :key="'search-'+item.kode">
                        <li class="flex items-center gap-2 py-1">
                            <input
                                type="checkbox"
                                class="size-4 accent-teal-700"
                                x-effect="syncCheckbox($el, item)"
                                :disabled="saving"
                                @change="toggle(item, $event)"
                            >
                            <span class="text-[0.8125rem]" x-text="item.nama"></span>
                            <span class="font-mono text-xs text-slate-500" x-text="item.kode"></span>
                        </li>
                    </template>
                </ul>
            </div>

            <div class="p-3" x-show="query.trim().length < 2">
                @if ($provinces === [])
                    <p class="text-[0.8125rem] text-slate-500">Belum ada data wilayah. Sinkronkan dulu dari sumber wilayah.</p>
                @else
                    <ul class="flex flex-col gap-1">
                        <template x-for="province in provinces" :key="province.kode">
                            <li>
                                <div class="flex items-center gap-2 py-1">
                                    <button
                                        type="button"
                                        class="inline-flex size-7 items-center justify-center border border-slate-300 bg-white text-slate-700"
                                        x-show="province.has_children"
                                        @click="toggleOpen(province)"
                                        :aria-expanded="isOpen(province.kode)"
                                    >
                                        <span class="sr-only" x-text="isOpen(province.kode) ? 'Tutup' : 'Buka'"></span>
                                        <span x-text="isOpen(province.kode) ? '−' : '+'"></span>
                                    </button>
                                    <span class="inline-flex size-7" x-show="!province.has_children"></span>
                                    <input
                                        type="checkbox"
                                        class="size-4 accent-teal-700"
                                        x-effect="syncCheckbox($el, province)"
                                        :disabled="saving"
                                        @change="toggle(province, $event)"
                                    >
                                    <span class="text-[0.8125rem] font-medium" x-text="province.nama"></span>
                                    <span class="font-mono text-xs text-slate-500" x-text="province.kode"></span>
                                </div>
                                <div class="mt-1 ml-3 border-l border-slate-300 pl-5" x-show="isOpen(province.kode)" x-cloak>
                                    <p class="py-1 text-xs text-slate-500" x-show="loading[province.kode]">Memuat…</p>
                                    <ul class="flex flex-col gap-1">
                                        <template x-for="city in children[province.kode] || []" :key="city.kode">
                                            <li>
                                                <div class="flex items-center gap-2 py-1">
                                                    <button
                                                        type="button"
                                                        class="inline-flex size-7 items-center justify-center border border-slate-300 bg-white text-slate-700"
                                                        x-show="city.has_children"
                                                        @click="toggleOpen(city)"
                                                    >
                                                        <span class="sr-only" x-text="isOpen(city.kode) ? 'Tutup' : 'Buka'"></span>
                                                        <span x-text="isOpen(city.kode) ? '−' : '+'"></span>
                                                    </button>
                                                    <span class="inline-flex size-7" x-show="!city.has_children"></span>
                                                    <input
                                                        type="checkbox"
                                                        class="size-4 accent-teal-700"
                                                        x-effect="syncCheckbox($el, city)"
                                                        :disabled="saving"
                                                        @change="toggle(city, $event)"
                                                    >
                                                    <span class="text-[0.8125rem]" x-text="city.nama"></span>
                                                    <span class="font-mono text-xs text-slate-500" x-text="city.kode"></span>
                                                </div>
                                                <div class="mt-1 ml-3 border-l border-slate-300 pl-5" x-show="isOpen(city.kode)" x-cloak>
                                                    <p class="py-1 text-xs text-slate-500" x-show="loading[city.kode]">Memuat…</p>
                                                    <ul class="flex flex-col gap-1">
                                                        <template x-for="district in children[city.kode] || []" :key="district.kode">
                                                            <li>
                                                                <div class="flex items-center gap-2 py-1">
                                                                    <button
                                                                        type="button"
                                                                        class="inline-flex size-7 items-center justify-center border border-slate-300 bg-white text-slate-700"
                                                                        x-show="district.has_children"
                                                                        @click="toggleOpen(district)"
                                                                    >
                                                                        <span class="sr-only" x-text="isOpen(district.kode) ? 'Tutup' : 'Buka'"></span>
                                                                        <span x-text="isOpen(district.kode) ? '−' : '+'"></span>
                                                                    </button>
                                                                    <span class="inline-flex size-7" x-show="!district.has_children"></span>
                                                                    <input
                                                                        type="checkbox"
                                                                        class="size-4 accent-teal-700"
                                                                        x-effect="syncCheckbox($el, district)"
                                                                        :disabled="saving"
                                                                        @change="toggle(district, $event)"
                                                                    >
                                                                    <span class="text-[0.8125rem]" x-text="district.nama"></span>
                                                                    <span class="font-mono text-xs text-slate-500" x-text="district.kode"></span>
                                                                </div>
                                                                <ul class="mt-1 ml-3 flex flex-col gap-1 border-l border-slate-300 pl-5" x-show="isOpen(district.kode)" x-cloak>
                                                                    <template x-for="village in children[district.kode] || []" :key="village.kode">
                                                                        <li class="flex items-center gap-2 py-1">
                                                                            <span class="inline-flex size-7"></span>
                                                                            <input
                                                                                type="checkbox"
                                                                                class="size-4 accent-teal-700"
                                                                                x-effect="syncCheckbox($el, village)"
                                                                                :disabled="saving"
                                                                                @change="toggle(village, $event)"
                                                                            >
                                                                            <span class="text-[0.8125rem]" x-text="village.nama"></span>
                                                                            <span class="font-mono text-xs text-slate-500" x-text="village.kode"></span>
                                                                        </li>
                                                                    </template>
                                                                </ul>
                                                            </li>
                                                        </template>
                                                    </ul>
                                                </div>
                                            </li>
                                        </template>
                                    </ul>
                                </div>
                            </li>
                        </template>
                    </ul>
                @endif
            </div>
        </div>
    @endunless
@endsection

@push('scripts')
    <script>
        function wilayahTree(config) {
            return {
                provinces: config.provinces,
                children: {},
                loading: {},
                open: {},
                results: [],
                query: '',
                searching: false,
                saving: false,
                activeCount: config.activeCount,
                totalCount: config.totalCount,
                boxState(node) {
                    if (!node.has_children) {
                        return node.is_active ? 'checked' : 'unchecked';
                    }

                    if (node.is_active && node.active_descendant_count === node.descendant_count) {
                        return 'checked';
                    }

                    if (!node.is_active && node.active_descendant_count === 0) {
                        return 'unchecked';
                    }

                    return 'indeterminate';
                },
                syncCheckbox(checkbox, node) {
                    const state = this.boxState(node);
                    checkbox.checked = state === 'checked';
                    checkbox.indeterminate = state === 'indeterminate';
                },
                isOpen(kode) {
                    return this.open[kode] === true;
                },
                async toggleOpen(node) {
                    if (this.open[node.kode]) {
                        this.open[node.kode] = false;
                        return;
                    }

                    this.open[node.kode] = true;

                    if (this.children[node.kode]) {
                        return;
                    }

                    this.loading[node.kode] = true;

                    try {
                        const response = await fetch(config.childrenUrl + '?parent=' + encodeURIComponent(node.kode), {
                            headers: { Accept: 'application/json' },
                        });
                        const payload = await response.json();
                        this.children[node.kode] = payload.items || [];
                    } finally {
                        this.loading[node.kode] = false;
                    }
                },
                async search() {
                    const query = this.query.trim();

                    if (query.length < 2) {
                        this.results = [];
                        return;
                    }

                    this.searching = true;

                    try {
                        const response = await fetch(config.searchUrl + '?q=' + encodeURIComponent(query), {
                            headers: { Accept: 'application/json' },
                        });
                        const payload = await response.json();
                        this.results = payload.items || [];
                    } finally {
                        this.searching = false;
                    }
                },
                eachNode(callback) {
                    this.provinces.forEach(callback);
                    this.results.forEach(callback);
                    Object.values(this.children).forEach((items) => items.forEach(callback));
                },
                applyNode(updated) {
                    this.eachNode((node) => {
                        if (node.kode === updated.kode) {
                            Object.assign(node, updated);
                        }
                    });
                },
                cascade(kode, active) {
                    this.eachNode((node) => {
                        if (node.kode !== kode && !node.kode.startsWith(kode + '.')) {
                            return;
                        }

                        node.is_active = active;

                        if (node.has_children) {
                            node.active_descendant_count = active ? node.descendant_count : 0;
                        }
                    });
                },
                restoreCheckbox(node, checkbox) {
                    const state = node.has_children ? this.boxState(node) : (node.is_active ? 'checked' : 'unchecked');
                    checkbox.checked = state === 'checked';
                    checkbox.indeterminate = state === 'indeterminate';
                },
                showError() {
                    window.dispatchEvent(new CustomEvent('sweetalert', {
                        detail: {
                            config: {
                                icon: 'error',
                                title: 'Gagal mengubah status wilayah',
                                text: 'Status wilayah tidak tersimpan. Coba lagi.',
                            },
                        },
                    }));
                },
                async toggle(node, event) {
                    const checkbox = event.target;
                    const active = checkbox.checked;

                    if (this.saving) {
                        this.restoreCheckbox(node, checkbox);
                        return;
                    }

                    this.saving = true;

                    try {
                        const response = await fetch(config.updateUrl, {
                            method: 'PUT',
                            headers: {
                                Accept: 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': config.csrf,
                            },
                            body: JSON.stringify({
                                kode: node.kode,
                                is_active: active,
                            }),
                        });

                        if (!response.ok) {
                            this.restoreCheckbox(node, checkbox);
                            this.showError();
                            return;
                        }

                        const payload = await response.json();
                        this.cascade(node.kode, active);
                        this.applyNode(payload.item);
                        (payload.ancestors || []).forEach((ancestor) => this.applyNode(ancestor));
                        this.activeCount = payload.active_count;
                    } catch (error) {
                        this.restoreCheckbox(node, checkbox);
                        this.showError();
                    } finally {
                        this.saving = false;
                    }
                },
            };
        }
    </script>
@endpush
