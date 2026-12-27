@extends('layouts.admin-app')

@section('title', 'Transaksi')
@section('heading', 'Transaksi')

@section('heading-icon')
    <x-icon name="lucide:receipt" width="1.05rem" height="1.05rem" />
@endsection

@section('content')
    <div class="mb-3 text-sm text-slate-500">
        <p>Buka detail pesanan untuk menyetujui atau menolak bukti pembayaran. Pengiriman belum diproses.</p>
    </div>

    @unless ($ready)
        <x-admin.alert type="warning">Jalankan migrasi transaksi sebelum melihat pesanan.</x-admin.alert>
    @else
        <div class="border border-slate-200 bg-white">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-[0.8125rem] [&_td]:border-b [&_td]:border-slate-200 [&_td]:px-3 [&_td]:py-2 [&_td]:align-middle [&_th]:border-b [&_th]:border-slate-200 [&_th]:bg-slate-50 [&_th]:px-3 [&_th]:py-2 [&_th]:font-medium [&_th]:text-slate-500">
                    <thead>
                        <tr>
                            <th>Nomor</th>
                            <th>Pembeli</th>
                            <th>Pembayaran</th>
                            <th>Pengiriman</th>
                            <th>Total</th>
                            <th>Batas bayar</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($transactions as $transaction)
                            <tr>
                                <td><strong>{{ $transaction->order_number }}</strong></td>
                                <td>{{ $transaction->user?->name ?? '—' }}</td>
                                <td>
                                    <x-admin.status-badge :tone="$paymentStatusTone($transaction->status)">
                                        {{ $paymentStatusLabel($transaction->status) }}
                                    </x-admin.status-badge>
                                </td>
                                <td>
                                    <x-admin.status-badge :tone="$deliveryStatusTone($transaction)">
                                        {{ $deliveryStatusLabel($transaction) }}
                                    </x-admin.status-badge>
                                </td>
                                <td>{{ $rupiah($transaction->payable_amount) }}</td>
                                <td>{{ $transaction->payment_deadline_at?->timezone('Asia/Jakarta')->translatedFormat('j M Y, H.i') ?? '—' }} WIB</td>
                                <td>
                                    <div class="flex flex-wrap justify-end gap-1.5">
                                        <x-admin.button
                                            href="{{ route('admin.transactions.show', $transaction) }}"
                                            icon="lucide:eye"
                                            icon-width="1rem"
                                            icon-height="1rem"
                                        >
                                            Lihat detail
                                        </x-admin.button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-3 py-4 text-center text-slate-500">Tidak ada transaksi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($transactions->hasPages())
                <div class="border-t border-slate-200 px-4 py-3 [&_a]:rounded-none [&_span]:rounded-none">
                    {{ $transactions->links() }}
                </div>
            @endif
        </div>
    @endunless
@endsection
