@csrf

<div class="mb-3">
    <label for="name" class="mb-1 block text-[0.8125rem] font-medium">Nama</label>
    <input
        id="name"
        class="w-full border border-slate-300 bg-white px-2.5 py-1.5 text-[0.8125rem] text-slate-900 outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/20"
        type="text"
        name="name"
        value="{{ old('name', $apiClient->name ?? '') }}"
        required
        autofocus
        autocomplete="off"
    >
    @error('name')
        <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
    @enderror
</div>
