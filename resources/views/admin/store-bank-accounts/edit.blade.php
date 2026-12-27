@extends('layouts.admin-app')

@section('title', 'Ubah rekening toko')
@section('heading', 'Ubah rekening toko')

@section('heading-icon')
    <x-icon name="lucide:landmark" width="1.05rem" height="1.05rem" />
@endsection

@section('content')
    <a href="{{ route('admin.store.edit') }}" class="mb-4 inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-900">
        <x-icon name="lucide:arrow-left" width="1rem" height="1rem" />
        <span>Kembali ke toko</span>
    </a>

    <form method="POST" action="{{ route('admin.store-bank-accounts.update', $account) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('admin.store-bank-accounts._form', ['account' => $account])

        <div class="mt-3 flex flex-wrap items-center gap-2">
            <x-admin.button type="submit" icon="lucide:check">
                Simpan
            </x-admin.button>
            <a href="{{ route('admin.store.edit') }}" class="text-sm text-slate-500 hover:text-slate-900">Batal</a>
        </div>
    </form>
@endsection
