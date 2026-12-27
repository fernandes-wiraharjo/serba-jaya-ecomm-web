<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', 'Admin') — {{ config('app.name', 'Serba Jaya') }}</title>

        @fonts
        @stack('styles')

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <script src="https://code.iconify.design/iconify-icon/2.3.0/iconify-icon.min.js"></script>
        <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js"></script>
    </head>
    <body
        class="min-h-screen bg-slate-100 font-sans text-slate-900 antialiased"
        x-data="{ sidebarOpen: false }"
        :class="{ 'overflow-hidden': sidebarOpen }"
        @keydown.escape.window="sidebarOpen = false"
    >
        <div class="min-h-screen lg:grid lg:grid-cols-[13.25rem_minmax(0,1fr)]">
            <button
                type="button"
                class="fixed inset-0 z-30 bg-slate-900/45 lg:hidden"
                x-show="sidebarOpen"
                x-cloak
                x-transition.opacity
                @click="sidebarOpen = false"
                aria-label="Tutup menu"
            ></button>

            <aside
                class="fixed inset-y-0 left-0 z-40 flex w-[13.25rem] flex-col border-r border-[#0b1f1f] bg-[#102a2a] text-white transition-transform lg:sticky lg:top-0 lg:h-screen lg:translate-x-0"
                :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            >
                <div class="flex items-center justify-between gap-2 border-b border-white/10 px-3 py-3">
                    <div class="flex min-w-0 items-center gap-2">
                        <span class="inline-flex size-7 shrink-0 items-center justify-center bg-teal-300/15 text-teal-300">
                            <x-icon name="lucide:store" width="1.25rem" height="1.25rem" />
                        </span>
                        <div class="min-w-0">
                            <div class="text-xs font-semibold tracking-[0.18em] text-teal-300 uppercase">{{ config('app.name', 'Serba Jaya') }}</div>
                            <div class="mt-0.5 text-xs text-[#9bb5b3]">Panel admin</div>
                        </div>
                    </div>

                    <button
                        type="button"
                        class="inline-flex size-10 shrink-0 items-center justify-center border border-white/20 lg:hidden"
                        @click="sidebarOpen = false"
                    >
                        <span class="sr-only">Tutup menu</span>
                        <x-icon name="lucide:x" />
                    </button>
                </div>

                <nav class="flex flex-1 flex-col gap-0.5 overflow-y-auto scrollbar-none p-2">
                    <a
                        href="{{ route('admin.dashboard') }}"
                        @click="sidebarOpen = false"
                        @class([
                            'flex items-center gap-2 px-2 py-1.5 text-[0.8125rem] font-medium text-[#d7e7e5] hover:bg-teal-300/15 hover:text-white',
                            'bg-teal-300/15 text-white' => request()->routeIs('admin.dashboard'),
                        ])
                    >
                        <x-icon name="lucide:layout-dashboard" width="1rem" height="1rem" />
                        <span>Dasbor</span>
                    </a>

                    <div>
                        <div class="mt-2 px-2 pt-1 pb-0.5 text-[0.68rem] font-semibold tracking-wide text-[#9bb5b3] uppercase">Katalog</div>
                        <a
                            href="{{ route('admin.products.index') }}"
                            @click="sidebarOpen = false"
                            @class([
                                'flex items-center gap-2 py-1.5 pr-2 pl-5 text-[0.8125rem] font-medium text-[#d7e7e5] hover:bg-teal-300/15 hover:text-white',
                                'bg-teal-300/15 text-white' => request()->routeIs('admin.products.*'),
                            ])
                        >
                            <x-icon name="lucide:package" width="1rem" height="1rem" />
                            <span>Produk</span>
                        </a>
                        <a
                            href="{{ route('admin.categories.index') }}"
                            @click="sidebarOpen = false"
                            @class([
                                'flex items-center gap-2 py-1.5 pr-2 pl-5 text-[0.8125rem] font-medium text-[#d7e7e5] hover:bg-teal-300/15 hover:text-white',
                                'bg-teal-300/15 text-white' => request()->routeIs('admin.categories.*'),
                            ])
                        >
                            <x-icon name="lucide:tags" width="1rem" height="1rem" />
                            <span>Kategori</span>
                        </a>
                        <a
                            href="{{ route('admin.banners.index') }}"
                            @click="sidebarOpen = false"
                            @class([
                                'flex items-center gap-2 py-1.5 pr-2 pl-5 text-[0.8125rem] font-medium text-[#d7e7e5] hover:bg-teal-300/15 hover:text-white',
                                'bg-teal-300/15 text-white' => request()->routeIs('admin.banners.*'),
                            ])
                        >
                            <x-icon name="lucide:image" width="1rem" height="1rem" />
                            <span>Banner</span>
                        </a>
                    </div>

                    <div>
                        <div class="mt-2 px-2 pt-1 pb-0.5 text-[0.68rem] font-semibold tracking-wide text-[#9bb5b3] uppercase">Penjualan</div>
                        <a
                            href="{{ route('admin.users.index') }}"
                            @click="sidebarOpen = false"
                            @class([
                                'flex items-center gap-2 py-1.5 pr-2 pl-5 text-[0.8125rem] font-medium text-[#d7e7e5] hover:bg-teal-300/15 hover:text-white',
                                'bg-teal-300/15 text-white' => request()->routeIs('admin.users.*'),
                            ])
                        >
                            <x-icon name="lucide:users" width="1rem" height="1rem" />
                            <span>Pengguna</span>
                        </a>
                        <a
                            href="{{ route('admin.transactions.index') }}"
                            @click="sidebarOpen = false"
                            @class([
                                'flex items-center gap-2 py-1.5 pr-2 pl-5 text-[0.8125rem] font-medium text-[#d7e7e5] hover:bg-teal-300/15 hover:text-white',
                                'bg-teal-300/15 text-white' => request()->routeIs('admin.transactions.*'),
                            ])
                        >
                            <x-icon name="lucide:receipt" width="1rem" height="1rem" />
                            <span>Transaksi</span>
                        </a>
                        <a
                            href="{{ route('admin.vouchers.index') }}"
                            @click="sidebarOpen = false"
                            @class([
                                'flex items-center gap-2 py-1.5 pr-2 pl-5 text-[0.8125rem] font-medium text-[#d7e7e5] hover:bg-teal-300/15 hover:text-white',
                                'bg-teal-300/15 text-white' => request()->routeIs('admin.vouchers.*'),
                            ])
                        >
                            <x-icon name="lucide:ticket" width="1rem" height="1rem" />
                            <span>Voucher</span>
                        </a>
                    </div>

                    <div>
                        <div class="mt-2 px-2 pt-1 pb-0.5 text-[0.68rem] font-semibold tracking-wide text-[#9bb5b3] uppercase">Pengaturan</div>
                        <a
                            href="{{ route('admin.store.edit') }}"
                            @click="sidebarOpen = false"
                            @class([
                                'flex items-center gap-2 py-1.5 pr-2 pl-5 text-[0.8125rem] font-medium text-[#d7e7e5] hover:bg-teal-300/15 hover:text-white',
                                'bg-teal-300/15 text-white' => request()->routeIs('admin.store.*', 'admin.store-bank-accounts.*'),
                            ])
                        >
                            <x-icon name="lucide:store" width="1rem" height="1rem" />
                            <span>Toko</span>
                        </a>
                        <a
                            href="{{ route('admin.shipping-rates.index') }}"
                            @click="sidebarOpen = false"
                            @class([
                                'flex items-center gap-2 py-1.5 pr-2 pl-5 text-[0.8125rem] font-medium text-[#d7e7e5] hover:bg-teal-300/15 hover:text-white',
                                'bg-teal-300/15 text-white' => request()->routeIs('admin.shipping-rates.*'),
                            ])
                        >
                            <x-icon name="lucide:truck" width="1rem" height="1rem" />
                            <span>Ongkir</span>
                        </a>
                        <a
                            href="{{ route('admin.shipping-slots.index') }}"
                            @click="sidebarOpen = false"
                            @class([
                                'flex items-center gap-2 py-1.5 pr-2 pl-5 text-[0.8125rem] font-medium text-[#d7e7e5] hover:bg-teal-300/15 hover:text-white',
                                'bg-teal-300/15 text-white' => request()->routeIs('admin.shipping-slots.*', 'admin.shipping-closed-dates.*'),
                            ])
                        >
                            <x-icon name="lucide:calendar-clock" width="1rem" height="1rem" />
                            <span>Jadwal</span>
                        </a>
                        <a
                            href="{{ route('admin.wilayah.index') }}"
                            @click="sidebarOpen = false"
                            @class([
                                'flex items-center gap-2 py-1.5 pr-2 pl-5 text-[0.8125rem] font-medium text-[#d7e7e5] hover:bg-teal-300/15 hover:text-white',
                                'bg-teal-300/15 text-white' => request()->routeIs('admin.wilayah.*'),
                            ])
                        >
                            <x-icon name="lucide:map-pinned" width="1rem" height="1rem" />
                            <span>Wilayah</span>
                        </a>
                    </div>

                    <div>
                        <div class="mt-2 px-2 pt-1 pb-0.5 text-[0.68rem] font-semibold tracking-wide text-[#9bb5b3] uppercase">Integrasi GF</div>
                        <a
                            href="{{ route('admin.gf.import') }}"
                            @click="sidebarOpen = false"
                            @class([
                                'flex items-center gap-2 py-1.5 pr-2 pl-5 text-[0.8125rem] font-medium text-[#d7e7e5] hover:bg-teal-300/15 hover:text-white',
                                'bg-teal-300/15 text-white' => request()->routeIs('admin.gf.*'),
                            ])
                        >
                            <x-icon name="lucide:file-up" width="1rem" height="1rem" />
                            <span>Impor dari GF</span>
                        </a>
                    </div>

                    <div>
                        <div class="mt-2 px-2 pt-1 pb-0.5 text-[0.68rem] font-semibold tracking-wide text-[#9bb5b3] uppercase">Sistem</div>
                        <a
                            href="{{ route('admin.admins.index') }}"
                            @click="sidebarOpen = false"
                            @class([
                                'flex items-center gap-2 py-1.5 pr-2 pl-5 text-[0.8125rem] font-medium text-[#d7e7e5] hover:bg-teal-300/15 hover:text-white',
                                'bg-teal-300/15 text-white' => request()->routeIs('admin.admins.*'),
                            ])
                        >
                            <x-icon name="lucide:shield-user" width="1rem" height="1rem" />
                            <span>Admin</span>
                        </a>
                        <a
                            href="{{ route('admin.api-clients.index') }}"
                            @click="sidebarOpen = false"
                            @class([
                                'flex items-center gap-2 py-1.5 pr-2 pl-5 text-[0.8125rem] font-medium text-[#d7e7e5] hover:bg-teal-300/15 hover:text-white',
                                'bg-teal-300/15 text-white' => request()->routeIs('admin.api-clients.*'),
                            ])
                        >
                            <x-icon name="lucide:key-round" width="1rem" height="1rem" />
                            <span>Klien API</span>
                        </a>
                    </div>
                </nav>

                <div class="flex items-center gap-2 border-t border-white/10 px-2 py-2.5">
                    <div class="min-w-0 flex-1 text-[0.8rem] text-[#9bb5b3]" title="{{ auth('admin')->user()->email }}">
                        <strong class="block truncate font-semibold text-white">{{ auth('admin')->user()->name }}</strong>
                        <span class="block truncate">{{ auth('admin')->user()->email }}</span>
                    </div>

                    <form method="POST" action="{{ route('admin.logout') }}" class="shrink-0">
                        @csrf
                        <x-admin.button
                            type="submit"
                            variant="danger"
                            icon="lucide:log-out"
                            title="Keluar"
                            aria-label="Keluar"
                        />
                    </form>
                </div>
            </aside>

            <div class="flex min-h-screen min-w-0 flex-col">
                <header class="flex items-center gap-2 border-b border-slate-200 bg-white px-3 py-2 lg:px-4">
                    <button
                        type="button"
                        class="inline-flex size-10 shrink-0 items-center justify-center border border-slate-300 bg-white lg:hidden"
                        @click="sidebarOpen = true"
                    >
                        <span class="sr-only">Buka menu</span>
                        <x-icon name="lucide:menu" />
                    </button>

                    @hasSection('heading-icon')
                        <span class="hidden text-teal-700 sm:inline-flex">
                            @yield('heading-icon')
                        </span>
                    @endif

                    <h1 class="min-w-0 truncate text-base font-semibold">@yield('heading', 'Dasbor')</h1>
                </header>

                <main class="p-3 lg:p-4">
                    <x-admin.flash />

                    @yield('content')
                </main>
            </div>
        </div>

        @sweetAlert
        @stack('scripts')
    </body>
</html>
