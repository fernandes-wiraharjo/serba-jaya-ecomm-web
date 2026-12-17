@extends('layouts.admin-app')

@section('title', 'Pengguna')
@section('heading', 'Pengguna')

@section('heading-icon')
    <x-icon name="lucide:users" width="1.05rem" height="1.05rem" />
@endsection

@section('content')
    <div class="mb-3 text-sm text-slate-500">
        <p>Buka detail pengguna. Naikkan pengguna reguler menjadi marketing dari kolom kode referral.</p>
    </div>

    <div class="border border-slate-200 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-[0.8125rem] [&_td]:border-b [&_td]:border-slate-200 [&_td]:px-3 [&_td]:py-2 [&_td]:align-middle [&_th]:border-b [&_th]:border-slate-200 [&_th]:bg-slate-50 [&_th]:px-3 [&_th]:py-2 [&_th]:font-medium [&_th]:text-slate-500">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Telepon</th>
                        <th>Peran</th>
                        <th>Kode referral</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td><strong>{{ $user->name }}</strong></td>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->phone ?? '—' }}</td>
                            <td>{{ ucfirst($user->role->value) }}</td>
                            <td>
                                @if ($user->referralCode)
                                    <code>{{ $user->referralCode->code }}</code>
                                @else
                                    @can('upgrade', $user)
                                        <form
                                            method="POST"
                                            action="{{ route('admin.users.upgrade', $user) }}"
                                            data-confirm
                                            data-confirm-icon="warning"
                                            data-confirm-title="Naikkan pengguna ini menjadi marketing?"
                                            data-confirm-text="Ini membuat kode referral mereka."
                                            data-confirm-button="Lanjut"
                                            data-confirm-cancel="Batal"
                                        >
                                            @csrf
                                            <x-admin.button
                                                type="submit"
                                                variant="warning-outline"
                                                icon="lucide:arrow-up-circle"
                                                icon-width="1rem"
                                                icon-height="1rem"
                                            >
                                                Jadikan marketing
                                            </x-admin.button>
                                        </form>
                                    @else
                                        —
                                    @endcan
                                @endif
                            </td>
                            <td>
                                <div class="flex flex-wrap justify-end gap-1.5">
                                    <x-admin.button
                                        href="{{ route('admin.users.show', $user) }}"
                                        icon="lucide:eye"
                                        icon-width="1rem"
                                        icon-height="1rem"
                                    >
                                        Lihat detail
                                    </x-admin.button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-3 py-4 text-center text-slate-500">Tidak ada pengguna.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="border-t border-slate-200 px-4 py-3 [&_a]:rounded-none [&_span]:rounded-none">
                {{ $users->links() }}
            </div>
        @endif
    </div>
@endsection
