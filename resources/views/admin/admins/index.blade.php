@extends('layouts.admin-app')

@section('title', 'Admin')
@section('heading', 'Admin')

@section('heading-icon')
    <x-icon name="lucide:shield-user" width="1.05rem" height="1.05rem" />
@endsection

@section('content')
    <div class="mb-3 flex flex-col gap-2 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between">
        <p>Kelola akun admin yang dapat mengakses panel ini.</p>

        <x-admin.button
            href="{{ route('admin.admins.create') }}"
            icon="lucide:plus"
        >
            Tambah admin
        </x-admin.button>
    </div>

    <div class="border border-slate-200 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-[0.8125rem] [&_td]:border-b [&_td]:border-slate-200 [&_td]:px-3 [&_td]:py-2 [&_td]:align-middle [&_th]:border-b [&_th]:border-slate-200 [&_th]:bg-slate-50 [&_th]:px-3 [&_th]:py-2 [&_th]:font-medium [&_th]:text-slate-500">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Dibuat</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($admins as $managedAdmin)
                        <tr>
                            <td>
                                <strong>{{ $managedAdmin->name }}</strong>
                                @if (auth('admin')->id() === $managedAdmin->id)
                                    <span class="ml-1.5 text-xs font-medium text-teal-700">Anda</span>
                                @endif
                            </td>
                            <td>{{ $managedAdmin->email }}</td>
                            <td>{{ $managedAdmin->created_at?->translatedFormat('j M Y') }}</td>
                            <td>
                                <div class="flex flex-wrap justify-end gap-1.5">
                                    <x-admin.button
                                        href="{{ route('admin.admins.edit', $managedAdmin) }}"
                                        variant="warning"
                                        icon="lucide:pencil"
                                        icon-width="1rem"
                                        icon-height="1rem"
                                    >
                                        Ubah
                                    </x-admin.button>

                                    @can('delete', $managedAdmin)
                                        <form
                                            method="POST"
                                            action="{{ route('admin.admins.destroy', $managedAdmin) }}"
                                            data-confirm
                                            data-confirm-icon="warning"
                                            data-confirm-title="Hapus akun admin ini?"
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
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-3 py-4 text-center text-slate-500">Tidak ada admin.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($admins->hasPages())
            <div class="border-t border-slate-200 px-4 py-3 [&_a]:rounded-none [&_span]:rounded-none">
                {{ $admins->links() }}
            </div>
        @endif
    </div>
@endsection
