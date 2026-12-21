@extends('layouts.admin-app')

@section('title', 'Klien API')
@section('heading', 'Klien API')

@section('heading-icon')
    <x-icon name="lucide:key-round" width="1.05rem" height="1.05rem" />
@endsection

@section('content')
    <div class="mb-3 flex justify-end">
        <x-admin.button
            href="{{ route('admin.api-clients.create') }}"
            icon="lucide:plus"
        >
            Tambah klien API
        </x-admin.button>
    </div>

    <div class="border border-slate-200 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-[0.8125rem] [&_td]:border-b [&_td]:border-slate-200 [&_td]:px-3 [&_td]:py-2 [&_td]:align-middle [&_th]:border-b [&_th]:border-slate-200 [&_th]:bg-slate-50 [&_th]:px-3 [&_th]:py-2 [&_th]:font-medium [&_th]:text-slate-500">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>ID klien</th>
                        <th>Rahasia</th>
                        <th>Dibuat</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($apiClients as $apiClient)
                        <tr>
                            <td><strong>{{ $apiClient->name }}</strong></td>
                            <td><code>{{ $apiClient->client_id }}</code></td>
                            <td><code>{{ $apiClient->secret }}</code></td>
                            <td>{{ $apiClient->created_at?->translatedFormat('j M Y') }}</td>
                            <td>
                                <div class="flex flex-wrap justify-end gap-1.5">
                                    <x-admin.button
                                        href="{{ route('admin.api-clients.edit', $apiClient) }}"
                                        variant="warning"
                                        icon="lucide:pencil"
                                        icon-width="1rem"
                                        icon-height="1rem"
                                    >
                                        Ubah
                                    </x-admin.button>

                                    <form
                                        method="POST"
                                        action="{{ route('admin.api-clients.regenerate', $apiClient) }}"
                                        data-confirm
                                        data-confirm-icon="warning"
                                        data-confirm-title="Buat ulang rahasia ini?"
                                        data-confirm-text="Rahasia yang sekarang akan berhenti berfungsi."
                                        data-confirm-button="Buat ulang"
                                        data-confirm-cancel="Batal"
                                    >
                                        @csrf
                                        <x-admin.button
                                            type="submit"
                                            variant="warning"
                                            icon="lucide:refresh-cw"
                                            icon-width="1rem"
                                            icon-height="1rem"
                                        >
                                            Buat ulang
                                        </x-admin.button>
                                    </form>

                                    <form
                                        method="POST"
                                        action="{{ route('admin.api-clients.destroy', $apiClient) }}"
                                        data-confirm
                                        data-confirm-icon="warning"
                                        data-confirm-title="Hapus klien API ini?"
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
                            <td colspan="5" class="px-3 py-4 text-center text-slate-500">Tidak ada klien API.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($apiClients->hasPages())
            <div class="border-t border-slate-200 px-4 py-3 [&_a]:rounded-none [&_span]:rounded-none">
                {{ $apiClients->links() }}
            </div>
        @endif
    </div>
@endsection
