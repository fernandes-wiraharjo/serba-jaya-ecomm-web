@php
    $control = 'w-full border border-slate-300 bg-white px-2.5 py-1.5 text-[0.8125rem] text-slate-900 outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/20';
    $field = $control.' h-[2.125rem]';
    $label = 'mb-1 block text-[0.8125rem] font-medium';
    $account = $account ?? null;
@endphp

<div class="grid items-start gap-4 lg:grid-cols-2">
    <section class="border border-slate-200 bg-white p-4">
        <div class="mb-3">
            <label for="bank_name" class="{{ $label }}">Nama bank</label>
            <input id="bank_name" class="{{ $field }}" type="text" name="bank_name" value="{{ old('bank_name', $account?->bank_name) }}" maxlength="100" required>
            @error('bank_name')
                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div class="mb-3">
            <label for="account_number" class="{{ $label }}">Nomor rekening</label>
            <input id="account_number" class="{{ $field }}" type="text" inputmode="numeric" name="account_number" value="{{ old('account_number', $account?->account_number) }}" maxlength="50" required>
            @error('account_number')
                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="account_name" class="{{ $label }}">Nama pemilik rekening</label>
            <input id="account_name" class="{{ $field }}" type="text" name="account_name" value="{{ old('account_name', $account?->account_name) }}" maxlength="255" required>
            @error('account_name')
                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>
    </section>

    <section class="border border-slate-200 bg-white p-4">
        <label for="logo" class="{{ $label }}">Logo bank</label>
        <div class="relative mb-2 h-32 overflow-hidden border border-slate-200 bg-slate-100">
            <img
                src="{{ $account?->logo_url ?? asset('images/product-placeholder.svg') }}"
                alt=""
                class="absolute inset-0 size-full object-contain"
            >
        </div>
        <input id="logo" class="{{ $field }}" type="file" name="logo" accept="image/jpeg,image/png,image/webp,image/gif" @required(! $account)>
        <p class="mt-1 text-xs text-slate-500">Logo diperkecil agar muat di 480×240 dan disimpan sebagai WebP.</p>
        @error('logo')
            <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
        @enderror
    </section>
</div>
