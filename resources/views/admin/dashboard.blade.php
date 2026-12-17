@extends('layouts.admin-app')

@section('title', 'Dasbor')
@section('heading', 'Dasbor')

@section('heading-icon')
    <x-icon name="lucide:layout-dashboard" width="1.05rem" height="1.05rem" />
@endsection

@section('content')
    <div class="border border-slate-200 bg-white">
        <div class="p-4">
            <h2 class="mb-2 text-xl font-semibold">Selamat datang, {{ auth('admin')->user()->name }}</h2>
            <p class="text-sm leading-6 text-slate-500">
                Akun admin Anda siap. Modul produk, pesanan, dan katalog bisa ditambahkan berikutnya.
            </p>
        </div>
    </div>
@endsection
