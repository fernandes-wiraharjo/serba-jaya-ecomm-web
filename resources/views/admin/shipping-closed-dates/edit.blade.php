@extends('layouts.admin-app')

@section('title', 'Ubah hari tutup')
@section('heading', 'Ubah hari tutup')

@section('heading-icon')
    <x-icon name="lucide:calendar-clock" width="1.05rem" height="1.05rem" />
@endsection

@section('content')
    <a href="{{ route('admin.shipping-slots.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-900">
        <x-icon name="lucide:arrow-left" width="1rem" height="1rem" />
        <span>Kembali ke jadwal</span>
    </a>

    <form method="POST" action="{{ route('admin.shipping-closed-dates.update', $closedDate) }}">
        @csrf
        @method('PUT')
        @include('admin.shipping-closed-dates._form', ['closedDate' => $closedDate])

        <div class="mt-3 flex flex-wrap items-center gap-2">
            <x-admin.button type="submit" icon="lucide:check">Simpan</x-admin.button>
            <a href="{{ route('admin.shipping-slots.index') }}" class="text-sm text-slate-500 hover:text-slate-900">Batal</a>
        </div>
    </form>
@endsection
