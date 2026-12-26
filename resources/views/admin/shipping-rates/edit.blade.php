@extends('layouts.admin-app')

@section('title', 'Ubah tarif ongkir')
@section('heading', 'Ubah tarif ongkir')

@section('heading-icon')
    <x-icon name="lucide:truck" width="1.05rem" height="1.05rem" />
@endsection

@section('content')
    <a href="{{ route('admin.shipping-rates.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-900">
        <x-icon name="lucide:arrow-left" width="1rem" height="1rem" />
        <span>Kembali ke ongkir</span>
    </a>

    <form method="POST" action="{{ route('admin.shipping-rates.update', $rate) }}">
        @csrf
        @method('PUT')
        @include('admin.shipping-rates._form', ['rate' => $rate])

        <div class="mt-3 flex flex-wrap items-center gap-2">
            <x-admin.button type="submit" icon="lucide:check">
                Simpan
            </x-admin.button>
            <a href="{{ route('admin.shipping-rates.index') }}" class="text-sm text-slate-500 hover:text-slate-900">Batal</a>
        </div>
    </form>
@endsection
