@extends('layouts.admin-app')

@section('title', 'Tambah klien API')
@section('heading', 'Tambah klien API')

@section('heading-icon')
    <x-icon name="lucide:key-round" width="1.05rem" height="1.05rem" />
@endsection

@section('content')
    <a href="{{ route('admin.api-clients.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-900">
        <x-icon name="lucide:arrow-left" width="1rem" height="1rem" />
        <span>Kembali ke klien API</span>
    </a>

    <div class="max-w-xl border border-slate-200 bg-white">
        <div class="p-4">
            <form method="POST" action="{{ route('admin.api-clients.store') }}">
                @include('admin.api-clients._form')

                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <x-admin.button type="submit" icon="lucide:check">
                        Buat klien API
                    </x-admin.button>

                    <a href="{{ route('admin.api-clients.index') }}" class="text-sm text-slate-500 hover:text-slate-900">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
