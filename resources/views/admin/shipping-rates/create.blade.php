@extends('layouts.admin-app')

@section('title', 'Tambah tarif ongkir')
@section('heading', 'Tambah tarif ongkir')

@section('heading-icon')
    <x-icon name="lucide:truck" width="1.05rem" height="1.05rem" />
@endsection

@section('content')
    <a href="{{ route('admin.shipping-rates.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-900">
        <x-icon name="lucide:arrow-left" width="1rem" height="1rem" />
        <span>Kembali ke ongkir</span>
    </a>

    @unless ($ready)
        <x-admin.alert type="warning">Jalankan migrasi ongkir sebelum menambah tarif.</x-admin.alert>
    @else
        <form method="POST" action="{{ route('admin.shipping-rates.store') }}">
            @csrf
            @include('admin.shipping-rates._form')

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <x-admin.button type="submit" icon="lucide:check">
                    Buat tarif
                </x-admin.button>
                <a href="{{ route('admin.shipping-rates.index') }}" class="text-sm text-slate-500 hover:text-slate-900">Batal</a>
            </div>
        </form>
    @endunless
@endsection
