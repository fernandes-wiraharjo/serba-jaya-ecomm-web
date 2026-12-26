@extends('layouts.admin-app')

@section('title', 'Banner')
@section('heading', 'Banner')

@section('heading-icon')
    <x-icon name="lucide:image" width="1.05rem" height="1.05rem" />
@endsection

@section('content')
    <div class="mb-3 flex flex-col gap-2 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between">
        <p>Kelola banner toko. Seret baris untuk mengubah urutan tampil.</p>

        <x-admin.button
            href="{{ route('admin.banners.create') }}"
            icon="lucide:plus"
        >
            Tambah banner
        </x-admin.button>
    </div>

    @unless ($ready)
        <x-admin.alert type="warning">Jalankan migrasi banner sebelum mengelola banner.</x-admin.alert>
    @else
        <div
            class="border border-slate-200 bg-white"
            x-data="bannerSorter({
                reorderUrl: {{ \Illuminate\Support\Js::from(route('admin.banners.reorder')) }},
            })"
        >
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-[0.8125rem] [&_td]:border-b [&_td]:border-slate-200 [&_td]:px-3 [&_td]:py-2 [&_td]:align-middle [&_th]:border-b [&_th]:border-slate-200 [&_th]:bg-slate-50 [&_th]:px-3 [&_th]:py-2 [&_th]:font-medium [&_th]:text-slate-500">
                    <thead>
                        <tr>
                            <th class="w-10"></th>
                            <th>Gambar</th>
                            <th>Judul</th>
                            <th>Periode</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody x-ref="list">
                        @forelse ($banners as $banner)
                            <tr
                                draggable="true"
                                data-id="{{ $banner->id }}"
                                class="bg-white"
                                @dragstart="start($event)"
                                @dragover.prevent="over($event)"
                                @drop.prevent="drop($event)"
                                @dragend="end()"
                            >
                                <td class="cursor-grab text-slate-400">
                                    <x-icon name="lucide:grip-vertical" width="1rem" height="1rem" />
                                </td>
                                <td>
                                    <div class="relative h-12 w-[5.35rem] overflow-hidden border border-slate-200 bg-slate-100">
                                        <img
                                            src="{{ $banner->image_url ?? asset('images/product-placeholder.svg') }}"
                                            alt=""
                                            class="absolute inset-0 size-full object-cover"
                                        >
                                    </div>
                                </td>
                                <td>
                                    <strong>{{ $banner->title }}</strong>
                                </td>
                                <td>
                                    @if ($banner->starts_on || $banner->ends_on)
                                        {{ $banner->starts_on?->translatedFormat('j M Y') ?? '—' }}
                                        –
                                        {{ $banner->ends_on?->translatedFormat('j M Y') ?? '—' }}
                                    @else
                                        Tanpa batas tanggal
                                    @endif
                                </td>
                                <td>
                                    @if ($banner->isActive())
                                        <span class="inline-flex items-center gap-1.5 bg-emerald-100 px-1.5 py-0.5 text-xs font-semibold text-emerald-700">Tampil</span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 bg-slate-100 px-1.5 py-0.5 text-xs font-semibold text-slate-600">Tidak tampil</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="flex flex-wrap justify-end gap-1.5">
                                        <x-admin.button
                                            href="{{ route('admin.banners.edit', $banner) }}"
                                            variant="warning"
                                            icon="lucide:pencil"
                                            icon-width="1rem"
                                            icon-height="1rem"
                                        >
                                            Ubah
                                        </x-admin.button>

                                        <form
                                            method="POST"
                                            action="{{ route('admin.banners.destroy', $banner) }}"
                                            data-confirm
                                            data-confirm-icon="warning"
                                            data-confirm-title="Hapus banner ini?"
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
                                <td colspan="6" class="px-3 py-4 text-center text-slate-500">Belum ada banner.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endunless
@endsection

@push('scripts')
    <script>
        function bannerSorter(config) {
            return {
                dragging: null,
                start(event) {
                    this.dragging = event.currentTarget;
                    event.dataTransfer.effectAllowed = 'move';
                    event.dataTransfer.setData('text/plain', event.currentTarget.dataset.id);
                    event.currentTarget.classList.add('opacity-50');
                },
                over(event) {
                    const row = event.currentTarget;
                    if (!this.dragging || row === this.dragging) {
                        return;
                    }
                    const list = this.$refs.list;
                    const rows = [...list.querySelectorAll('tr[data-id]')];
                    const draggingIndex = rows.indexOf(this.dragging);
                    const targetIndex = rows.indexOf(row);
                    if (draggingIndex < targetIndex) {
                        row.after(this.dragging);
                    } else {
                        row.before(this.dragging);
                    }
                },
                async drop() {
                    await this.save();
                },
                async end() {
                    if (this.dragging) {
                        this.dragging.classList.remove('opacity-50');
                    }
                    this.dragging = null;
                },
                async save() {
                    const ids = [...this.$refs.list.querySelectorAll('tr[data-id]')].map((row) => Number(row.dataset.id));
                    if (ids.length === 0) {
                        return;
                    }
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
                    try {
                        const response = await fetch(config.reorderUrl, {
                            method: 'POST',
                            headers: {
                                Accept: 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': token,
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            body: JSON.stringify({ ids }),
                        });
                        if (!response.ok) {
                            throw new Error('reorder failed');
                        }
                    } catch (error) {
                        window.dispatchEvent(new CustomEvent('sweetalert', {
                            detail: {
                                config: {
                                    icon: 'error',
                                    title: 'Urutan gagal disimpan',
                                    text: 'Muat ulang halaman lalu coba lagi.',
                                },
                            },
                        }));
                    }
                },
            };
        }
    </script>
@endpush
