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

    <x-admin.order-steps
        :steps="$progressSteps"
        :deadline-passed="$paymentDeadlinePassed"
        :can-finish="$canFinishOrder"
        :finish-action="route('admin.transactions.finish', $transaction)"
    />

    <div class="grid items-start gap-4 lg:grid-cols-2">
        <div class="flex flex-col gap-4">
            @if ($canShipOrder || ($transaction->fulfillment->value === 'delivery' && $transaction->status->value === 'payment_confirmed' && ! $courierReady))
                <section class="border border-amber-400 bg-white shadow-lg shadow-amber-400/50">
                    <div class="border-b border-amber-300 bg-amber-50 px-4 py-3">
                        <h2 class="text-sm font-semibold text-amber-950">
                            {{ $transaction->fulfillment->value === 'pickup' ? 'Siap diambil' : 'Kirim pesanan' }}
                        </h2>
                    </div>
                    <div class="p-4">
                        @if ($transaction->fulfillment->value === 'delivery' && ! $courierReady)
                            <p class="text-sm text-amber-800">Jalankan migrasi kurir sebelum mengirim pesanan.</p>
                        @elseif ($transaction->fulfillment->value === 'pickup')
                            <p class="mb-3 text-sm text-slate-500">Tandai pesanan ini siap diambil pembeli di toko.</p>
                            <form
                                method="POST"
                                action="{{ route('admin.transactions.ship', $transaction) }}"
                                data-confirm
                                data-confirm-icon="question"
                                data-confirm-title="Tandai siap diambil?"
                                data-confirm-text="Pembeli dapat mengambil pesanan ini di toko."
                                data-confirm-button="Ya, tandai siap"
                                data-confirm-cancel="Batal"
                            >
                                @csrf
                                <x-admin.button type="submit" icon="lucide:package-check">
                                    Tandai siap diambil
                                </x-admin.button>
                            </form>
                        @else
                            <p class="mb-3 text-sm text-slate-500">Isi nama dan nomor HP kurir, termasuk kurir toko, Gojek, atau Grab.</p>
                            <form
                                method="POST"
                                action="{{ route('admin.transactions.ship', $transaction) }}"
                                data-confirm
                                data-confirm-icon="question"
                                data-confirm-title="Kirim pesanan ini?"
                                data-confirm-text="Pesanan akan ditandai dikirim dengan data kurir ini."
                                data-confirm-button="Ya, kirim"
                                data-confirm-cancel="Batal"
                            >
                                @csrf
                                <label for="courier_name" class="mb-1 block text-[0.8125rem] font-medium">Nama kurir</label>
                                <input
                                    id="courier_name"
                                    class="h-[2.125rem] w-full border border-slate-300 bg-white px-2.5 py-1.5 text-[0.8125rem] text-slate-900 outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/20"
                                    type="text"
                                    name="courier_name"
                                    value="{{ old('courier_name') }}"
                                    maxlength="100"
                                    required
                                >
                                @error('courier_name')
                                    <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                                @enderror

                                <label for="courier_phone" class="mb-1 mt-3 block text-[0.8125rem] font-medium">Nomor HP kurir</label>
                                <input
                                    id="courier_phone"
                                    class="h-[2.125rem] w-full border border-slate-300 bg-white px-2.5 py-1.5 text-[0.8125rem] text-slate-900 outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/20"
                                    type="tel"
                                    name="courier_phone"
                                    value="{{ old('courier_phone') }}"
                                    maxlength="20"
                                    required
                                >
                                @error('courier_phone')
                                    <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                                @enderror

                                <div class="mt-3">
                                    <x-admin.button type="submit" icon="lucide:truck">
                                        Kirim pesanan
                                    </x-admin.button>
                                </div>
                            </form>
                        @endif
                    </div>
                </section>
            @endif

            <section class="border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-4 py-3">
                <h2 class="text-sm font-semibold">Informasi pembeli</h2>
            </div>
            <div class="p-4">
                <dl class="grid grid-cols-[9.5rem_1fr] gap-x-4 gap-y-3 text-sm [&_dt]:text-slate-500">
                    <dt>Pembeli</dt>
                    <dd>{{ $transaction->user?->name ?? '—' }}</dd>

                    <dt>Pembayaran</dt>
                    <dd>
                        <x-admin.status-badge :tone="$paymentStatusTone">{{ $paymentStatusLabel }}</x-admin.status-badge>
                    </dd>

                    <dt>Pengiriman</dt>
                    <dd class="flex flex-wrap items-center gap-2">
                        <x-admin.status-badge :tone="$deliveryStatusTone">{{ $deliveryStatusLabel }}</x-admin.status-badge>
                        @if ($courierReady && filled($transaction->courier_name))
                            <span>{{ $transaction->courier_name }}</span>
                            <span>{{ $transaction->courier_phone ?? '—' }}</span>
                        @endif
                    </dd>

                    <dt>Dibuat</dt>
                    <dd>{{ $transaction->createdAtInJakarta()?->translatedFormat('j M Y, H.i') ?? '—' }} WIB</dd>

                    <dt>Batas bayar</dt>
                    <dd>{{ $transaction->paymentDeadlineInJakarta()?->translatedFormat('j M Y, H.i') ?? '—' }} WIB</dd>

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
        </div>

        <div class="flex flex-col gap-4">
            <section
                @class([
                    'bg-white',
                    'border border-amber-400 shadow-lg shadow-amber-400/50' => $highlightPaymentReview,
                    'border border-slate-200' => ! $highlightPaymentReview,
                ])
                x-data="{ rejectOpen: @js($errors->has('reason') || $errors->has('reason_code')), reasonCode: @js(old('reason_code', '')), historyOpen: false }"
            >
                <div @class([
                    'border-b px-4 py-3',
                    'border-amber-300 bg-amber-50' => $highlightPaymentReview,
                    'border-slate-200' => ! $highlightPaymentReview,
                ])>
                    <h2 @class(['text-sm font-semibold', 'text-amber-950' => $highlightPaymentReview])>Total belanja</h2>
                </div>
                <div class="p-4">
                    <dl class="grid grid-cols-[9.5rem_1fr] gap-x-4 gap-y-3 text-sm [&_dt]:text-slate-500">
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
                        <dd class="font-medium">{{ $rupiah($transaction->payable_amount) }}</dd>
                    </dl>

                    <div class="mt-4 border-t border-slate-200 pt-4">
                        <p class="mb-2 text-sm font-medium text-slate-500">Bukti pembayaran</p>

                        @if (filled($paymentRejectionReason))
                            <p class="mb-3 text-sm text-red-700">Alasan penolakan: {{ $paymentRejectionReason }}</p>
                        @endif

                        @unless ($confirmationReady)
                            <p class="mb-3 text-sm text-amber-800">Jalankan migrasi konfirmasi pembayaran sebelum menyetujui atau menolak.</p>
                        @endunless

                        <div class="flex items-start gap-4">
                            <div class="min-w-0 flex-1">
                                @if (filled($paymentProofUrl))
                                    <a href="{{ $paymentProofUrl }}" target="_blank" rel="noopener noreferrer">
                                        <img src="{{ $paymentProofUrl }}" alt="Bukti pembayaran" class="max-h-40 max-w-full object-contain">
                                    </a>
                                @else
                                    <p class="text-sm text-slate-500">Belum ada bukti pembayaran.</p>
                                @endif
                            </div>

                            @if ($canConfirmPayment || $confirmationReady)
                                <div class="flex w-40 shrink-0 flex-col gap-2">
                                    @if ($canConfirmPayment)
                                        <form
                                            method="POST"
                                            action="{{ route('admin.transactions.approve', $transaction) }}"
                                            data-confirm
                                            data-confirm-icon="question"
                                            data-confirm-title="Setujui pembayaran ini?"
                                            data-confirm-text="Pesanan akan ditandai pembayaran dikonfirmasi."
                                            data-confirm-button="Ya, setujui"
                                            data-confirm-cancel="Batal"
                                        >
                                            @csrf
                                            <x-admin.button type="submit" icon="lucide:check" :block="true">
                                                Setujui
                                            </x-admin.button>
                                        </form>

                                        <x-admin.button type="button" variant="danger" icon="lucide:x" :block="true" @click="rejectOpen = true">
                                            Tolak
                                        </x-admin.button>
                                    @endif

                                    @if ($confirmationReady)
                                        <x-admin.button type="button" variant="secondary" icon="lucide:history" :block="true" @click="historyOpen = true">
                                            Lihat riwayat
                                        </x-admin.button>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                @if ($canConfirmPayment)
                    <div
                        class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/45 p-4"
                        x-show="rejectOpen"
                        x-cloak
                        @click.self="rejectOpen = false"
                        @keydown.escape.window="rejectOpen = false"
                    >
                        <div class="mt-10 w-full max-w-lg border border-slate-200 bg-white" role="dialog" aria-modal="true" aria-labelledby="reject-payment-title">
                            <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-4 py-3">
                                <h2 id="reject-payment-title" class="text-base font-semibold">Tolak pembayaran</h2>
                                <button type="button" class="text-sm text-slate-500 hover:text-slate-900" @click="rejectOpen = false">Tutup</button>
                            </div>
                            <form
                                method="POST"
                                action="{{ route('admin.transactions.reject', $transaction) }}"
                                class="p-4"
                                data-confirm
                                data-confirm-icon="warning"
                                data-confirm-title="Tolak pembayaran ini?"
                                data-confirm-text="Pembeli dapat mengunggah bukti pembayaran baru."
                                data-confirm-button="Ya, tolak"
                                data-confirm-cancel="Batal"
                            >
                                @csrf
                                <label for="reason_code" class="mb-1 block text-[0.8125rem] font-medium">Alasan penolakan</label>
                                <select
                                    id="reason_code"
                                    name="reason_code"
                                    x-model="reasonCode"
                                    required
                                    class="h-[2.125rem] w-full border border-slate-300 bg-white px-2.5 py-1.5 text-[0.8125rem] text-slate-900 outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/20"
                                >
                                    <option value="">Pilih alasan</option>
                                    @foreach ($rejectionReasonOptions as $option)
                                        <option value="{{ $option->value }}" @selected(old('reason_code') === $option->value)>{{ $option->label() }}</option>
                                    @endforeach
                                </select>
                                @error('reason_code')
                                    <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                                @enderror
                                <div class="mt-3" x-show="reasonCode === 'other'" x-cloak>
                                    <label for="reason" class="mb-1 block text-[0.8125rem] font-medium">Alasan lainnya</label>
                                    <textarea
                                        id="reason"
                                        name="reason"
                                        rows="3"
                                        maxlength="500"
                                        x-bind:required="reasonCode === 'other'"
                                        class="w-full border border-slate-300 bg-white px-2.5 py-1.5 text-[0.8125rem] text-slate-900 outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/20"
                                    >{{ old('reason') }}</textarea>
                                    @error('reason')
                                        <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <x-admin.button type="submit" variant="danger" icon="lucide:x">
                                        Tolak pembayaran
                                    </x-admin.button>
                                    <x-admin.button type="button" variant="secondary" @click="rejectOpen = false">
                                        Batal
                                    </x-admin.button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endif

                @if ($confirmationReady)
                    <div
                        class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/45 p-4"
                        x-show="historyOpen"
                        x-cloak
                        @click.self="historyOpen = false"
                        @keydown.escape.window="historyOpen = false"
                    >
                        <div class="mt-10 w-full max-w-lg border border-slate-200 bg-white" role="dialog" aria-modal="true" aria-labelledby="payment-history-title">
                            <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-4 py-3">
                                <h2 id="payment-history-title" class="text-base font-semibold">Riwayat konfirmasi</h2>
                                <button type="button" class="text-sm text-slate-500 hover:text-slate-900" @click="historyOpen = false">Tutup</button>
                            </div>
                            <div class="max-h-[70vh] overflow-y-auto p-4">
                                @forelse ($paymentConfirmations as $confirmation)
                                    <div @class(['text-sm', 'mt-3 border-t border-slate-200 pt-3' => ! $loop->first])>
                                        <p class="font-medium">
                                            @if ($confirmation->decision->value === 'pending')
                                                Bukti diunggah, menunggu konfirmasi
                                            @elseif ($confirmation->decision->value === 'approved')
                                                Disetujui oleh {{ $confirmation->admin_name }}
                                            @else
                                                Ditolak oleh {{ $confirmation->admin_name }}
                                            @endif
                                        </p>
                                        <p class="mt-0.5 text-slate-500">
                                            {{ $confirmation->created_at?->timezone('Asia/Jakarta')->translatedFormat('j M Y, H.i') ?? '—' }} WIB
                                        </p>
                                        @if (filled($confirmation->payment_proof_url))
                                            <a href="{{ $confirmation->payment_proof_url }}" target="_blank" rel="noopener noreferrer" class="mt-2 inline-block">
                                                <img src="{{ $confirmation->payment_proof_url }}" alt="Bukti pembayaran" class="max-h-40 object-contain">
                                            </a>
                                        @endif
                                        @if (filled($confirmation->reason))
                                            <p class="mt-1 text-slate-700">{{ $confirmation->reason }}</p>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-sm text-slate-500">Belum ada bukti pembayaran.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                @endif
            </section>
        </div>
    </div>

    <div class="mt-4 border border-slate-200 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-[0.8125rem] [&_td]:border-b [&_td]:border-slate-200 [&_td]:px-3 [&_td]:py-2 [&_th]:border-b [&_th]:border-slate-200 [&_th]:bg-slate-50 [&_th]:px-3 [&_th]:py-2 [&_th]:font-medium [&_th]:text-slate-500">
                <thead>
                    <tr>
                        <th>Kode</th>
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
                            <td class="font-mono text-slate-700">{{ $item->code }}</td>
                            <td>
                                {{ $item->name }}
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
                            <td colspan="6" class="px-3 py-4 text-center text-slate-500">Tidak ada item.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
