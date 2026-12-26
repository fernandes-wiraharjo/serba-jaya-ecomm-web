@extends('layouts.admin-app')

@section('title', 'Ubah banner')
@section('heading', 'Ubah banner')

@section('heading-icon')
    <x-icon name="lucide:image" width="1.05rem" height="1.05rem" />
@endsection

@section('content')
    <a href="{{ route('admin.banners.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-900">
        <x-icon name="lucide:arrow-left" width="1rem" height="1rem" />
        <span>Kembali ke banner</span>
    </a>

    <form method="POST" action="{{ route('admin.banners.update', $banner) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('admin.banners._form', ['banner' => $banner])

        <div class="mt-3 flex flex-wrap items-center gap-2">
            <x-admin.button type="submit" icon="lucide:check">
                Simpan
            </x-admin.button>
            <a href="{{ route('admin.banners.index') }}" class="text-sm text-slate-500 hover:text-slate-900">Batal</a>
        </div>
    </form>
@endsection
