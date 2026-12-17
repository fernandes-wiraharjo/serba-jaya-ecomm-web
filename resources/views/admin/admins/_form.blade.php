@csrf

<div class="mb-3">
    <label for="name" class="mb-1 block text-[0.8125rem] font-medium">Nama</label>
    <input
        id="name"
        class="w-full border border-slate-300 bg-white px-2.5 py-1.5 text-[0.8125rem] text-slate-900 outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/20"
        type="text"
        name="name"
        value="{{ old('name', $admin->name ?? '') }}"
        required
        autofocus
        autocomplete="name"
    >
    @error('name')
        <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
    @enderror
</div>

<div class="mb-3">
    <label for="email" class="mb-1 block text-[0.8125rem] font-medium">Email</label>
    <input
        id="email"
        class="w-full border border-slate-300 bg-white px-2.5 py-1.5 text-[0.8125rem] text-slate-900 outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/20"
        type="email"
        name="email"
        value="{{ old('email', $admin->email ?? '') }}"
        required
        autocomplete="username"
    >
    @error('email')
        <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
    @enderror
</div>

<div class="mb-3">
    <label for="password" class="mb-1 block text-[0.8125rem] font-medium">
        Kata sandi
        @isset($admin)
            <span class="font-normal text-slate-500">(kosongkan untuk mempertahankan yang sekarang)</span>
        @endisset
    </label>
    <input
        id="password"
        class="w-full border border-slate-300 bg-white px-2.5 py-1.5 text-[0.8125rem] text-slate-900 outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/20"
        type="password"
        name="password"
        @isset($admin) @else required @endisset
        autocomplete="new-password"
    >
    @error('password')
        <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
    @enderror
</div>

<div class="mb-3">
    <label for="password_confirmation" class="mb-1 block text-[0.8125rem] font-medium">Ulangi kata sandi</label>
    <input
        id="password_confirmation"
        class="w-full border border-slate-300 bg-white px-2.5 py-1.5 text-[0.8125rem] text-slate-900 outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/20"
        type="password"
        name="password_confirmation"
        @isset($admin) @else required @endisset
        autocomplete="new-password"
    >
</div>
