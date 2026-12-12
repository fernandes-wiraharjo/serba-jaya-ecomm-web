@extends('layouts.admin-app')

@section('title', 'Edit admin')
@section('heading', 'Edit admin')

@section('heading-icon')
    <x-icon name="lucide:user-pen" width="1.05rem" height="1.05rem" />
@endsection

@section('content')
    <a href="{{ route('admin.admins.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-900">
        <x-icon name="lucide:arrow-left" width="1rem" height="1rem" />
        <span>Back to admins</span>
    </a>

    <div class="max-w-xl border border-slate-200 bg-white">
        <div class="p-4">
            <form method="POST" action="{{ route('admin.admins.update', $admin) }}">
                @method('PUT')
                @include('admin.admins._form', ['admin' => $admin])

                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <x-admin.button type="submit" icon="lucide:check">
                        Save changes
                    </x-admin.button>

                    <a href="{{ route('admin.admins.index') }}" class="text-sm text-slate-500 hover:text-slate-900">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
