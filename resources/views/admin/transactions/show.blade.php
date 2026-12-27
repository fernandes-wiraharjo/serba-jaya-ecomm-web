@extends('layouts.admin-app')

@section('title', $transaction->order_number)
@section('heading', $transaction->order_number)

@section('heading-icon')
    <x-icon name="lucide:receipt" width="1.05rem" height="1.05rem" />
@endsection

@section('content')
    <a href="{{ route('admin.transactions.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-900">
        <x-icon name="lucide:arrow-left" width="1rem" height="1rem" />
        <span>Kembali ke transaksi</span>
    </a>

    <x-admin.order-steps :steps="$progressSteps" :deadline-passed="$paymentDeadlinePassed" />

    <div class="grid items-start gap-4 lg:grid-cols-2">
        <section class="border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-4 py-3">
                <h2 class="text-sm font-semibold">Informasi pembeli</h2>
            </div>
            <div class="p-4">
                <dl class="grid grid-cols-[9.5rem_1fr] gap-x-4 gap-y-3 text-sm [&_dd]:font-semibold [&_dt]:text-slate-500">
                    <dt>Pembeli</dt>
                    <dd>{{ $transaction->user?->name ?? '—' }}</dd>

                    <dt>Pembayaran</dt>
                    <dd>
                        <x-admin.status-badge :tone="$paymentStatusTone">{{ $paymentStatusLabel }}</x-admin.status-badge>
                    </dd>

                    <dt>Pengiriman</dt>
                    <dd>
                        <x-admin.status-badge :tone="$deliveryStatusTone">{{ $deliveryStatusLabel }}</x-admin.status-badge>
                    </dd>

                    <dt>Dibuat</dt>
                    <dd>{{ $transaction->created_at?->timezone('Asia/Jakarta')->translatedFormat('j M Y, H.i') ?? '—' }} WIB</dd>

                    <dt>Batas bayar</dt>
                    <dd>{{ $transaction->payment_deadline_at?->timezone('Asia/Jakarta')->translatedFormat('j M Y, H.i') ?? '—' }} WIB</dd>

                    <dt>Pemenuhan</dt>
                    <dd>{{ $fulfillmentLabel }}</dd>

                    <dt>Metode kirim</dt>
                    <dd>{{ $shippingLabel }}</dd>

                    @if ($transaction->scheduled_on)
                        <dt>Jadwal</dt>
                        <dd>
                            {{ $transaction->scheduled_on->translatedFormat('j M Y') }}
                            {{ substr((string) $transaction->shipping_slot_starts_at, 0, 5) }}
                        </dd>
                    @endif

                    <dt>Penerima</dt>
                    <dd>{{ $transaction->recipient_name ?? '—' }}</dd>

                    <dt>Telepon</dt>
                    <dd>{{ $transaction->recipient_phone ?? '—' }}</dd>

                    <dt>Alamat</dt>
                    <dd>{{ $transaction->fulfillment->value === 'pickup' ? ($transaction->pickup_address ?? '—') : ($transaction->shipping_address ?? '—') }}</dd>

                    <dt>Catatan kurir</dt>
                    <dd>{{ $transaction->courier_note ?? '—' }}</dd>
                </dl>
            </div>
        </section>

        <div class="flex flex-col gap-4">
            <section class="border border-slate-200 bg-white">
                <div class="border-b border-slate-200 px-4 py-3">
                    <h2 class="text-sm font-semibold">Total belanja</h2>
                </div>
                <div class="p-4">
                    <dl class="grid grid-cols-[9.5rem_1fr] gap-x-4 gap-y-3 text-sm [&_dd]:font-semibold [&_dt]:text-slate-500">
                        <dt>Belanja</dt>
                        <dd>{{ $rupiah($transaction->merchandise_total) }}</dd>

                        <dt>Ongkir</dt>
                        <dd>{{ $rupiah($transaction->shipping_cost) }}</dd>

                        <dt>Voucher</dt>
                        <dd>
                            @if ($transaction->coupon_code)
                                {{ $transaction->coupon_code }} (−{{ $rupiah($transaction->discount_amount) }})
                            @else
                                —
                            @endif
                        </dd>

                        <dt>Poin</dt>
                        <dd>
                            @if ($transaction->reward_points_used > 0)
                                {{ $transaction->reward_points_used }} poin (−{{ $rupiah($transaction->reward_discount) }})
                            @else
                                —
                            @endif
                        </dd>

                        <dt>Total bayar</dt>
                        <dd>{{ $rupiah($transaction->payable_amount) }}</dd>
                    </dl>
                </div>
            </section>

            <section class="border border-slate-200 bg-white">
                <div class="border-b border-slate-200 px-4 py-3">
                    <h2 class="text-sm font-semibold">Bukti pembayaran</h2>
                </div>
                <div class="p-4">
                    @if (filled($paymentProofUrl))
                        <a href="{{ $paymentProofUrl }}" target="_blank" rel="noopener noreferrer">
                            <img src="{{ $paymentProofUrl }}" alt="Bukti pembayaran" class="max-h-80 w-full object-contain">
                        </a>
                    @else
                        <p class="text-sm text-slate-500">Belum ada bukti pembayaran.</p>
                    @endif
                </div>
            </section>
        </div>
    </div>

    <div class="mt-4 border border-slate-200 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-[0.8125rem] [&_td]:border-b [&_td]:border-slate-200 [&_td]:px-3 [&_td]:py-2 [&_th]:border-b [&_th]:border-slate-200 [&_th]:bg-slate-50 [&_th]:px-3 [&_th]:py-2 [&_th]:font-medium [&_th]:text-slate-500">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Satuan</th>
                        <th>Jumlah</th>
                        <th>Harga</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transaction->items as $item)
                        <tr>
                            <td>
                                <strong>{{ $item->name }}</strong>
                                @if ($item->note)
                                    <div class="text-slate-500">{{ $item->note }}</div>
                                @endif
                            </td>
                            <td>{{ $item->unit }}</td>
                            <td>{{ $item->quantity }}</td>
                            <td>{{ $rupiah($item->unit_promo_price ?? $item->unit_price) }}</td>
                            <td>{{ $rupiah($item->line_total) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-3 py-4 text-center text-slate-500">Tidak ada item.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
