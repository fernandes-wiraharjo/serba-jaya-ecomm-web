@extends('layouts.admin-app')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')

@section('heading-icon')
    <x-icon name="lucide:layout-dashboard" width="1.05rem" height="1.05rem" />
@endsection

@section('content')
    <div class="border border-slate-200 bg-white">
        <div class="p-4">
            <h2 class="mb-2 text-xl font-semibold">Welcome, {{ auth('admin')->user()->name }}</h2>
            <p class="text-sm leading-6 text-slate-500">
                Your admin account is ready. Product, order, and catalog modules can be added next.
            </p>
        </div>
    </div>
@endsection
