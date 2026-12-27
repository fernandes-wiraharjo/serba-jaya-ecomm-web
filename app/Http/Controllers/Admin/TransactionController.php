<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CartFulfillment;
use App\Enums\ShippingMethod;
use App\Enums\TransactionStatus;
use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Support\TransactionProgress;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Number;
use Illuminate\View\View;

class TransactionController extends Controller
{
    /**
     * Display shop transactions.
     */
    public function index(): View
    {
        $this->authorize('viewAny', Transaction::class);

        $ready = Schema::hasTable('transactions');

        return view('admin.transactions.index', [
            'ready' => $ready,
            'transactions' => $ready
                ? Transaction::query()->with('user')->latest()->orderByDesc('id')->paginate(10)
                : collect(),
            'rupiah' => fn (int $amount): string => 'Rp '.Number::format($amount, locale: 'id'),
            'paymentStatusLabel' => fn (TransactionStatus $status): string => $this->paymentStatusLabel($status),
            'paymentStatusTone' => fn (TransactionStatus $status): string => $this->paymentStatusTone($status),
            'deliveryStatusLabel' => fn (Transaction $transaction): string => $this->deliveryStatusLabel($transaction),
            'deliveryStatusTone' => fn (Transaction $transaction): string => $this->deliveryStatusTone($transaction),
        ]);
    }

    /**
     * Display one transaction.
     */
    public function show(string $transaction, TransactionProgress $progress): View
    {
        if (! Schema::hasTable('transactions')) {
            abort(404);
        }

        $transaction = Transaction::query()->where('order_number', $transaction)->firstOrFail();

        $this->authorize('view', $transaction);

        $transaction->load(['user', 'items']);

        return view('admin.transactions.show', [
            'transaction' => $transaction,
            'rupiah' => fn (int $amount): string => 'Rp '.Number::format($amount, locale: 'id'),
            'paymentStatusLabel' => $this->paymentStatusLabel($transaction->status),
            'paymentStatusTone' => $this->paymentStatusTone($transaction->status),
            'deliveryStatusLabel' => $this->deliveryStatusLabel($transaction),
            'deliveryStatusTone' => $this->deliveryStatusTone($transaction),
            'progressSteps' => $progress->steps($transaction),
            'paymentDeadlinePassed' => $progress->paymentDeadlinePassed($transaction),
            'paymentProofUrl' => Schema::hasColumn('transactions', 'payment_proof_path')
                ? $transaction->payment_proof_url
                : null,
            'fulfillmentLabel' => $transaction->fulfillment === CartFulfillment::Pickup ? 'Ambil di toko' : 'Diantar',
            'shippingLabel' => match ($transaction->shipping_method) {
                ShippingMethod::Priority => 'Prioritas',
                ShippingMethod::Scheduled => 'Terjadwal',
                default => '—',
            },
        ]);
    }

    private function paymentStatusLabel(TransactionStatus $status): string
    {
        return match ($status) {
            TransactionStatus::PendingPayment => 'Menunggu pembayaran',
            TransactionStatus::PendingConfirmation => 'Menunggu konfirmasi',
        };
    }

    private function paymentStatusTone(TransactionStatus $status): string
    {
        return match ($status) {
            TransactionStatus::PendingPayment => 'amber',
            TransactionStatus::PendingConfirmation => 'sky',
        };
    }

    /**
     * Delivery has not started while payment is still waiting or unconfirmed.
     */
    private function deliveryStatusLabel(Transaction $transaction): string
    {
        return match ($transaction->status) {
            TransactionStatus::PendingPayment, TransactionStatus::PendingConfirmation => 'Belum diproses',
        };
    }

    private function deliveryStatusTone(Transaction $transaction): string
    {
        return match ($transaction->status) {
            TransactionStatus::PendingPayment, TransactionStatus::PendingConfirmation => 'slate',
        };
    }
}
