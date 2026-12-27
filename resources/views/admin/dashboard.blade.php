@extends('layouts.admin-app')

@section('title', 'Dasbor')
@section('heading', 'Dasbor')

@section('heading-icon')
    <x-icon name="lucide:layout-dashboard" width="1.05rem" height="1.05rem" />
@endsection

@section('content')
    <p class="mb-3 text-sm text-slate-500">Selamat datang, {{ auth('admin')->user()->name }}</p>

    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,7fr)_minmax(0,3fr)]">
        <section class="border border-slate-200 bg-white">
            <div class="flex flex-wrap items-end justify-between gap-3 border-b border-slate-200 px-4 py-3">
                <div>
                    <h2 class="text-base font-semibold">Grafik pembelian</h2>
                    <p class="text-xs text-slate-500">14 hari terakhir, waktu WIB</p>
                </div>
                <div class="text-right">
                    <p class="text-lg font-semibold">{{ $rupiah($purchaseChart['total_amount']) }}</p>
                    <p class="text-xs text-slate-500">{{ \Illuminate\Support\Number::format($purchaseChart['total_count'], locale: 'id') }} pesanan dibayar</p>
                </div>
            </div>
            <div class="px-3 py-4">
                <div class="flex h-64 items-end gap-1" role="img" aria-label="Grafik pembelian 14 hari terakhir">
                    @foreach ($purchaseChart['days'] as $day)
                        <div class="flex min-w-0 flex-1 flex-col items-center gap-1">
                            <div class="flex h-52 w-full items-end bg-slate-50">
                                <div
                                    class="w-full bg-teal-700"
                                    style="height: {{ $day['height'] }}%"
                                    title="{{ $day['label'] }}: {{ $rupiah($day['amount']) }}"
                                ></div>
                            </div>
                            <span class="truncate text-[0.625rem] text-slate-500">{{ $day['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="border border-amber-400 bg-white">
            <div class="border-b border-amber-300 bg-amber-50 px-4 py-3">
                <h2 class="text-base font-semibold text-amber-950">Tugas</h2>
            </div>
            <ul>
                @foreach ($todoTasks as $task)
                    <li class="border-b border-slate-200 last:border-b-0">
                        <a
                            href="{{ $task['href'] }}"
                            class="flex items-center justify-between gap-3 px-4 py-3 hover:bg-slate-50"
                        >
                            <span class="text-sm">{{ $task['label'] }}</span>
                            <span class="text-sm font-semibold">{{ \Illuminate\Support\Number::format($task['count'], locale: 'id') }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
@endsection
