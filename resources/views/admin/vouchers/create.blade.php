@extends('layouts.admin-app')

@section('title', 'Tambah voucher')
@section('heading', 'Tambah voucher')

@section('heading-icon')
    <x-icon name="lucide:ticket" width="1.05rem" height="1.05rem" />
@endsection

@section('content')
    <a href="{{ route('admin.vouchers.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-900">
        <x-icon name="lucide:arrow-left" width="1rem" height="1rem" />
        <span>Kembali ke voucher</span>
    </a>

    @unless ($ready)
        <x-admin.alert type="warning">Jalankan migrasi voucher sebelum menambah voucher.</x-admin.alert>
    @else
        <form method="POST" action="{{ route('admin.vouchers.store') }}" enctype="multipart/form-data">
            @csrf
            @include('admin.vouchers._form')

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <x-admin.button type="submit" icon="lucide:check">
                    Buat voucher
                </x-admin.button>
                <a href="{{ route('admin.vouchers.index') }}" class="text-sm text-slate-500 hover:text-slate-900">Batal</a>
            </div>
        </form>
    @endunless
@endsection
