@php
    $control = 'w-full border border-slate-300 bg-white px-2.5 py-1.5 text-[0.8125rem] text-slate-900 outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/20';
    $field = $control.' h-[2.125rem]';
    $label = 'mb-1 block text-[0.8125rem] font-medium';
    $rate = $rate ?? null;
@endphp

<section class="border border-slate-200 bg-white p-4">
    <div class="mb-3 grid gap-3 sm:grid-cols-2">
        <div>
            <label for="min_km" class="{{ $label }}">Jarak mulai (km)</label>
            <input id="min_km" class="{{ $field }}" type="text" inputmode="decimal" name="min_km" value="{{ old('min_km', $rate?->min_km) }}" required>
            @error('min_km')
                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="max_km" class="{{ $label }}">Jarak sampai (km)</label>
            <input id="max_km" class="{{ $field }}" type="text" inputmode="decimal" name="max_km" value="{{ old('max_km', $rate?->max_km) }}" required>
            @error('max_km')
                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>
    </div>
    <p class="mb-3 text-xs text-slate-500">Rentang boleh bersambung, misalnya 0–5 lalu 5–10. Rentang tidak boleh saling menimpa.</p>

    <div class="grid gap-3 sm:grid-cols-2">
        <div>
            <label for="priority_price" class="{{ $label }}">Harga prioritas</label>
            <input id="priority_price" class="{{ $field }}" type="number" min="0" step="1" name="priority_price" value="{{ old('priority_price', $rate?->priority_price) }}" required>
            @error('priority_price')
                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="scheduled_price" class="{{ $label }}">Harga terjadwal</label>
            <input id="scheduled_price" class="{{ $field }}" type="number" min="0" step="1" name="scheduled_price" value="{{ old('scheduled_price', $rate?->scheduled_price) }}" required>
            @error('scheduled_price')
                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>
    </div>
</section>
