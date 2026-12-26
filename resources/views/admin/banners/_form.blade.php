@php
    $control = 'w-full border border-slate-300 bg-white px-2.5 py-1.5 text-[0.8125rem] text-slate-900 outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/20';
    $field = $control.' h-[2.125rem]';
    $label = 'mb-1 block text-[0.8125rem] font-medium';
    $banner = $banner ?? null;
@endphp

<div class="grid items-start gap-4 lg:grid-cols-2">
    <section class="border border-slate-200 bg-white p-4">
        <div class="mb-3">
            <label for="title" class="{{ $label }}">Judul</label>
            <input id="title" class="{{ $field }}" type="text" name="title" value="{{ old('title', $banner?->title) }}" maxlength="255" required>
            @error('title')
                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div class="mb-3 grid gap-3 sm:grid-cols-2">
            <div>
                <label for="starts_on" class="{{ $label }}">Tanggal mulai</label>
                <input id="starts_on" class="{{ $field }}" type="date" name="starts_on" value="{{ old('starts_on', $banner?->starts_on?->toDateString()) }}">
                <p class="mt-1 text-xs text-slate-500">Kosongkan jika langsung tampil.</p>
                @error('starts_on')
                    <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="ends_on" class="{{ $label }}">Tanggal selesai</label>
                <input id="ends_on" class="{{ $field }}" type="date" name="ends_on" value="{{ old('ends_on', $banner?->ends_on?->toDateString()) }}">
                <p class="mt-1 text-xs text-slate-500">Kosongkan jika tanpa batas akhir.</p>
                @error('ends_on')
                    <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <label for="description" class="{{ $label }}">Deskripsi</label>
            <textarea id="description" name="description" rows="8" class="{{ $control }}">{{ old('description', $banner?->description) }}</textarea>
            <p class="mt-1 text-xs text-slate-500">Judul, tebal, miring, garis bawah, dan daftar. Gambar, video, tautan, dan jenis huruf tidak disimpan.</p>
            @error('description')
                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>
    </section>

    <section class="border border-slate-200 bg-white p-4">
        <div>
            <label for="image" class="{{ $label }}">Gambar 16:9</label>
            <div class="relative mb-2 aspect-video overflow-hidden border border-slate-200 bg-slate-100">
                <img
                    src="{{ $banner?->image_url ?? asset('images/product-placeholder.svg') }}"
                    alt=""
                    class="absolute inset-0 size-full object-cover"
                >
            </div>
            <input id="image" class="{{ $field }}" type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" @required(! $banner)>
            <p class="mt-1 text-xs text-slate-500">Gambar dipotong ke rasio 16:9 dan diubah ukurannya menjadi 1280×720.</p>
            @error('image')
                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>
    </section>
</div>

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.css">
@endpush

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.js"></script>
    <script>
        $('#description').summernote({
            height: 220,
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
