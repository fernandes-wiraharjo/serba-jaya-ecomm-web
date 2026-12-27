@php
    $control = 'w-full border border-slate-300 bg-white px-2.5 py-1.5 text-[0.8125rem] text-slate-900 outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/20';
    $field = $control.' h-[2.125rem]';
    $label = 'mb-1 block text-[0.8125rem] font-medium';
    $closedDate = $closedDate ?? null;
    $allowRange = $allowRange ?? false;
@endphp

<section class="border border-slate-200 bg-white p-4">
    <div class="mb-3 grid gap-3 {{ $allowRange ? 'sm:grid-cols-3' : 'sm:grid-cols-2' }}">
        <div>
            <label for="closed_on" class="{{ $label }}">{{ $allowRange ? 'Tanggal mulai' : 'Tanggal' }}</label>
            <input id="closed_on" class="{{ $field }}" type="date" name="closed_on" value="{{ old('closed_on', $closedDate?->closed_on?->toDateString()) }}" required>
            @error('closed_on')
                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>
        @if ($allowRange)
            <div>
                <label for="closed_until" class="{{ $label }}">Tanggal selesai</label>
                <input id="closed_until" class="{{ $field }}" type="date" name="closed_until" value="{{ old('closed_until') }}">
                @error('closed_until')
                    <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>
        @endif
        <div>
            <label for="reason" class="{{ $label }}">Keterangan</label>
            <input id="reason" class="{{ $field }}" type="text" name="reason" maxlength="100" value="{{ old('reason', $closedDate?->reason) }}" placeholder="Hari libur atau toko tutup">
            @error('reason')
                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>
    </div>
    @if ($allowRange)
        <p class="text-xs text-slate-500">Kosongkan tanggal selesai jika hanya satu hari. Isi rentang untuk libur beberapa hari, misalnya Lebaran. Setiap tanggal disimpan terpisah, jadi satu hari di rentang itu masih bisa diubah atau dihapus.</p>
    @else
        <p class="text-xs text-slate-500">Pada tanggal ini semua slot terjadwal tidak bisa dipilih. Jika tanggal itu hari ini, pengiriman prioritas juga dinonaktifkan.</p>
    @endif
</section>
