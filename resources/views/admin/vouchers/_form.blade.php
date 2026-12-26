@php
    $control = 'w-full border border-slate-300 bg-white px-2.5 py-1.5 text-[0.8125rem] text-slate-900 outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/20';
    $field = $control.' h-[2.125rem]';
    $label = 'mb-1 block text-[0.8125rem] font-medium';
    $voucher = $voucher ?? null;
    $applyTo = old('apply_to', $voucher?->apply_to?->value ?? 'cart');
    $valueType = old('value_type', $voucher?->value_type?->value ?? 'fixed');
    $selectedProductIds = array_map('intval', old('product_ids', $voucher?->products?->pluck('id')->all() ?? []));
    $selectedGroupIds = array_map('intval', old('group_ids', $voucher?->categories?->pluck('group_id')->all() ?? []));
@endphp

<div x-data="{ applyTo: {{ \Illuminate\Support\Js::from($applyTo) }}, valueType: {{ \Illuminate\Support\Js::from($valueType) }}, hints: {{ \Illuminate\Support\Js::from(collect($applyToOptions)->mapWithKeys(fn ($option) => [$option->value => $option->hint()])) }} }">
<div class="grid items-start gap-4 lg:grid-cols-2">
    <section class="border border-slate-200 bg-white p-4">
        <div class="mb-3">
            <label for="code" class="{{ $label }}">Kode voucher</label>
            @if ($voucher)
                <input id="code" class="{{ $field }} bg-slate-50 font-mono uppercase" type="text" value="{{ $voucher->code }}" readonly>
                <p class="mt-1 text-xs text-slate-500">Kode hanya bisa diubah saat membuat voucher, sebelum disimpan.</p>
            @else
                <input id="code" class="{{ $field }} font-mono uppercase" type="text" name="code" value="{{ old('code', $generatedCode) }}" maxlength="50" required>
                <p class="mt-1 text-xs text-slate-500">Kode dibuat otomatis dan masih bisa diubah sebelum disimpan.</p>
            @endif
            @error('code')
                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div class="mb-3">
            <label for="apply_to" class="{{ $label }}">Berlaku untuk</label>
            <select id="apply_to" class="{{ $field }}" name="apply_to" x-model="applyTo" required>
                @foreach ($applyToOptions as $option)
                    <option value="{{ $option->value }}" @selected($applyTo === $option->value)>{{ $option->label() }}</option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-slate-500" x-text="hints[applyTo]"></p>
            @error('apply_to')
                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div class="mb-3 grid gap-3 sm:grid-cols-2">
            <div>
                <label for="value_type" class="{{ $label }}">Jenis nilai</label>
                <select id="value_type" class="{{ $field }}" name="value_type" x-model="valueType" required>
                    @foreach ($valueTypeOptions as $option)
                        <option value="{{ $option->value }}" @selected($valueType === $option->value)>{{ $option->label() }}</option>
                    @endforeach
                </select>
                @error('value_type')
                    <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="value" class="{{ $label }}">Nilai</label>
                <input id="value" class="{{ $field }}" type="number" name="value" min="1" step="1" value="{{ old('value', $voucher?->value) }}" required>
                @error('value')
                    <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="mb-3" x-show="valueType === 'percentage'" x-cloak>
            <label for="max_amount" class="{{ $label }}">Maksimal potongan</label>
            <input id="max_amount" class="{{ $field }}" type="number" name="max_amount" min="1" step="1" value="{{ old('max_amount', $voucher?->max_amount) }}">
            <p class="mt-1 text-xs text-slate-500">Wajib diisi jika jenis nilai persentase.</p>
            @error('max_amount')
                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div class="mb-3 grid gap-3 sm:grid-cols-2">
            <div>
                <label for="min_purchase" class="{{ $label }}">Minimal belanja</label>
                <input id="min_purchase" class="{{ $field }}" type="number" name="min_purchase" min="0" step="1" value="{{ old('min_purchase', $voucher?->min_purchase) }}">
                @error('min_purchase')
                    <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="min_shipping_cost" class="{{ $label }}">Minimal ongkir</label>
                <input id="min_shipping_cost" class="{{ $field }}" type="number" name="min_shipping_cost" min="0" step="1" value="{{ old('min_shipping_cost', $voucher?->min_shipping_cost) }}">
                @error('min_shipping_cost')
                    <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="mb-3 grid gap-3 sm:grid-cols-2">
            <div>
                <label for="starts_on" class="{{ $label }}">Tanggal mulai</label>
                <input id="starts_on" class="{{ $field }}" type="date" name="starts_on" value="{{ old('starts_on', $voucher?->starts_on?->toDateString()) }}">
                @error('starts_on')
                    <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="ends_on" class="{{ $label }}">Tanggal selesai</label>
                <input id="ends_on" class="{{ $field }}" type="date" name="ends_on" value="{{ old('ends_on', $voucher?->ends_on?->toDateString()) }}">
                @error('ends_on')
                    <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <label for="usage_limit" class="{{ $label }}">Batas pemakaian</label>
            <input id="usage_limit" class="{{ $field }}" type="number" name="usage_limit" min="1" step="1" value="{{ old('usage_limit', $voucher?->usage_limit) }}" placeholder="Kosongkan jika tanpa batas">
            @error('usage_limit')
                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>
    </section>

    <section class="border border-slate-200 bg-white p-4">
        <div class="mb-3">
            <label for="image" class="{{ $label }}">Gambar</label>
            <div class="relative mb-2 h-32 overflow-hidden border border-slate-200 bg-slate-100">
                <img
                    src="{{ $voucher?->image_url ?? asset('images/product-placeholder.svg') }}"
                    alt=""
                    class="absolute inset-0 size-full object-contain"
                >
            </div>
            <input id="image" class="{{ $field }}" type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
            @error('image')
                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
            @enderror
            @if ($voucher?->image_path)
                <label class="mt-2 flex items-center gap-1.5 text-[0.8125rem]">
                    <input type="checkbox" name="remove_image" value="1" class="size-auto" @checked(old('remove_image'))>
                    <span>Hapus gambar saat ini</span>
                </label>
            @endif
        </div>

        <div>
            <label for="description" class="{{ $label }}">Deskripsi</label>
            <textarea id="description" name="description" rows="6" class="{{ $control }}">{{ old('description', $voucher?->description) }}</textarea>
            <p class="mt-1 text-xs text-slate-500">Judul, tebal, miring, garis bawah, dan daftar. Gambar, video, tautan, dan jenis huruf tidak disimpan.</p>
            @error('description')
                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>
    </section>
</div>

<div class="mt-4" x-show="applyTo === 'items'" x-cloak>
<div
    class="border border-slate-200 bg-white p-4"
    id="product-picker"
    x-data="voucherTargetPicker({
        items: {{ \Illuminate\Support\Js::from($products) }},
        selectedIds: {{ \Illuminate\Support\Js::from($selectedProductIds) }},
        searchKeys: ['code', 'name', 'group_name'],
        inputName: 'product_ids[]',
        emptyAvailable: 'Tidak ada produk.',
        emptySelected: 'Belum ada produk dipilih.',
    })"
>
    <h2 class="text-sm font-semibold">Produk terpilih</h2>
    <p class="mt-1 text-xs text-slate-500">Cari di kiri, pilih, lalu hapus dari kanan untuk mengembalikan.</p>
    @unless ($catalogReady)
        <p class="mt-3 text-sm text-slate-500">Impor katalog GF sebelum memilih produk.</p>
    @else
        @include('admin.vouchers._picker')
    @endunless
    @error('product_ids')
        <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
    @enderror
</div>
</div>

<div class="mt-4" x-show="applyTo === 'categories'" x-cloak>
<div
    class="border border-slate-200 bg-white p-4"
    id="category-picker"
    x-data="voucherTargetPicker({
        items: {{ \Illuminate\Support\Js::from($categories) }},
        selectedIds: {{ \Illuminate\Support\Js::from($selectedGroupIds) }},
        searchKeys: ['name'],
        inputName: 'group_ids[]',
        emptyAvailable: 'Tidak ada kategori.',
        emptySelected: 'Belum ada kategori dipilih.',
    })"
>
    <h2 class="text-sm font-semibold">Kategori terpilih</h2>
    <p class="mt-1 text-xs text-slate-500">Cari di kiri, pilih, lalu hapus dari kanan untuk mengembalikan.</p>
    @unless ($catalogReady)
        <p class="mt-3 text-sm text-slate-500">Impor katalog GF sebelum memilih kategori.</p>
    @else
        @include('admin.vouchers._picker')
    @endunless
    @error('group_ids')
        <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
    @enderror
</div>
</div>
</div>

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.css">
    <style>
        [x-cloak] { display: none !important; }
    </style>
@endpush

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.js"></script>
    <script>
        function voucherTargetPicker(config) {
            return {
                query: '',
                items: config.items,
                selectedIds: config.selectedIds.map(Number),
                searchKeys: config.searchKeys,
                inputName: config.inputName,
                emptyAvailable: config.emptyAvailable,
                emptySelected: config.emptySelected,
                matches(item) {
                    const query = this.query.trim().toLowerCase();
                    if (query === '') {
                        return true;
                    }
                    return this.searchKeys.some((key) => String(item[key] ?? '').toLowerCase().includes(query));
                },
                available() {
                    return this.items.filter((item) => !this.selectedIds.includes(Number(item.id)) && this.matches(item));
                },
                selected() {
                    return this.items.filter((item) => this.selectedIds.includes(Number(item.id)));
                },
                add(id) {
                    id = Number(id);
                    if (!this.selectedIds.includes(id)) {
                        this.selectedIds.push(id);
                    }
                },
                remove(id) {
                    id = Number(id);
                    this.selectedIds = this.selectedIds.filter((selectedId) => selectedId !== id);
                },
                label(item) {
                    return item.code ? item.code + ' — ' + item.name : item.name;
                },
            };
        }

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
