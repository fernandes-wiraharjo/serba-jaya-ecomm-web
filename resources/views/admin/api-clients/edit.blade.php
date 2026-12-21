@extends('layouts.admin-app')

@section('title', 'Ubah klien API')
@section('heading', 'Ubah klien API')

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
            <div class="mb-3">
                <label class="mb-1 block text-[0.8125rem] font-medium">ID klien</label>
                <p><code class="break-all">{{ $apiClient->client_id }}</code></p>
            </div>

            <div class="mb-3">
                <label class="mb-1 block text-[0.8125rem] font-medium">Rahasia</label>
                <p><code class="break-all">{{ $apiClient->secret }}</code></p>
            </div>

            <form method="POST" action="{{ route('admin.api-clients.update', $apiClient) }}">
                @method('PUT')
                @include('admin.api-clients._form', ['apiClient' => $apiClient])

                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <x-admin.button type="submit" icon="lucide:check">
                        Simpan
                    </x-admin.button>

                    <a href="{{ route('admin.api-clients.index') }}" class="text-sm text-slate-500 hover:text-slate-900">Batal</a>
                </div>
            </form>

            <form
                method="POST"
                action="{{ route('admin.api-clients.regenerate', $apiClient) }}"
                data-confirm
                data-confirm-icon="warning"
                data-confirm-title="Buat ulang rahasia ini?"
                data-confirm-text="Rahasia yang sekarang akan berhenti berfungsi."
                data-confirm-button="Buat ulang"
                data-confirm-cancel="Batal"
            >
                @csrf
                <x-admin.button type="submit" variant="warning" icon="lucide:refresh-cw">
                    Buat ulang rahasia
                </x-admin.button>
            </form>
        </div>
    </div>
@endsection
