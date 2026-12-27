@extends('layouts.admin-app')

@section('title', 'Tambah rekening toko')
@section('heading', 'Tambah rekening toko')

@section('heading-icon')
    <x-icon name="lucide:landmark" width="1.05rem" height="1.05rem" />
@endsection

@section('content')
    <a href="{{ route('admin.store.edit') }}" class="mb-4 inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-900">
        <x-icon name="lucide:arrow-left" width="1rem" height="1rem" />
        <span>Kembali ke toko</span>
    </a>

    @unless ($ready)
        <x-admin.alert type="warning">Jalankan migrasi rekening toko sebelum menambah rekening.</x-admin.alert>
    @else
        <form method="POST" action="{{ route('admin.store-bank-accounts.store') }}" enctype="multipart/form-data">
            @csrf
            @include('admin.store-bank-accounts._form')

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <x-admin.button type="submit" icon="lucide:check">
                    Simpan rekening
                </x-admin.button>
                <a href="{{ route('admin.store.edit') }}" class="text-sm text-slate-500 hover:text-slate-900">Batal</a>
            </div>
        </form>
    @endunless
@endsection
