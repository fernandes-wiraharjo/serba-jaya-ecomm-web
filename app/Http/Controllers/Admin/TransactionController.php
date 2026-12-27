<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CartFulfillment;
use App\Enums\PaymentConfirmationDecision;
use App\Enums\PaymentRejectionReason;
use App\Enums\ShippingMethod;
use App\Enums\TransactionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectTransactionPaymentRequest;
use App\Http\Requests\Admin\ShipTransactionRequest;
use App\Models\Admin;
use App\Models\Transaction;
use App\Support\PaymentConfirmation;
use App\Support\TransactionFulfillment;
use App\Support\TransactionProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        $transaction = $this->transaction($transaction);

        $this->authorize('view', $transaction);

        $relations = ['user', 'items'];

        if (Schema::hasTable('transaction_payment_confirmations')) {
            $relations[] = 'paymentConfirmations';
        }

        $transaction->load($relations);

        $paymentProofUrl = Schema::hasTable('transaction_payment_confirmations')
            && Schema::hasColumn('transaction_payment_confirmations', 'payment_proof_path')
            ? $transaction->payment_proof_url
            : null;

        return view('admin.transactions.show', [
            'transaction' => $transaction,
            'rupiah' => fn (int $amount): string => 'Rp '.Number::format($amount, locale: 'id'),
            'paymentStatusLabel' => $this->paymentStatusLabel($transaction->status),
            'paymentStatusTone' => $this->paymentStatusTone($transaction->status),
            'deliveryStatusLabel' => $this->deliveryStatusLabel($transaction),
            'deliveryStatusTone' => $this->deliveryStatusTone($transaction),
            'progressSteps' => $progress->steps($transaction),
            'paymentDeadlinePassed' => $progress->paymentDeadlinePassed($transaction),
            'paymentProofUrl' => $paymentProofUrl,
            'paymentRejectionReason' => $transaction->paymentRejectionReason(),
            'paymentConfirmations' => Schema::hasTable('transaction_payment_confirmations')
                ? $transaction->paymentConfirmations
                : collect(),
            'canConfirmPayment' => Schema::hasTable('transaction_payment_confirmations')
                && $transaction->status === TransactionStatus::PendingConfirmation
                && filled($paymentProofUrl),
            'highlightPaymentReview' => $transaction->status === TransactionStatus::PendingConfirmation,
            'canShipOrder' => $transaction->status === TransactionStatus::PaymentConfirmed
                && (
                    $transaction->fulfillment === CartFulfillment::Pickup
                    || (
                        Schema::hasColumn('transactions', 'courier_name')
                        && Schema::hasColumn('transactions', 'courier_phone')
                    )
                ),
            'canFinishOrder' => in_array($transaction->status, [
                TransactionStatus::Shipped,
                TransactionStatus::ReadyForPickup,
            ], true),
            'courierReady' => Schema::hasColumn('transactions', 'courier_name')
                && Schema::hasColumn('transactions', 'courier_phone'),
            'confirmationReady' => Schema::hasTable('transaction_payment_confirmations'),
            'rejectionReasonOptions' => PaymentRejectionReason::cases(),
            'fulfillmentLabel' => $transaction->fulfillment === CartFulfillment::Pickup ? 'Ambil di toko' : 'Diantar',
            'shippingLabel' => match ($transaction->shipping_method) {
                ShippingMethod::Priority => 'Prioritas',
                ShippingMethod::Scheduled => 'Terjadwal',
                default => '—',
            },
        ]);
    }

    /**
     * Approve the uploaded payment proof and log the admin who confirmed it.
     */
    public function approve(Request $request, string $transaction, PaymentConfirmation $confirmations): RedirectResponse
    {
        $transaction = $this->transaction($transaction);

        $this->authorize('confirmPayment', $transaction);

        return $this->recordConfirmation(
            $request,
            $transaction,
            $confirmations,
            PaymentConfirmationDecision::Approved,
            null,
            'Pembayaran dikonfirmasi.',
        );
    }

    /**
     * Reject the uploaded payment proof and log the admin who rejected it.
     */
    public function reject(RejectTransactionPaymentRequest $request, string $transaction, PaymentConfirmation $confirmations): RedirectResponse
    {
        $transaction = $this->transaction($transaction);

        $this->authorize('confirmPayment', $transaction);

        return $this->recordConfirmation(
            $request,
            $transaction,
            $confirmations,
            PaymentConfirmationDecision::Rejected,
            (string) $request->validated('reason'),
            'Pembayaran ditolak. Pembeli dapat mengunggah bukti baru.',
        );
    }

    private function recordConfirmation(
        Request $request,
        Transaction $transaction,
        PaymentConfirmation $confirmations,
        PaymentConfirmationDecision $decision,
        ?string $reason,
        string $success,
    ): RedirectResponse {
        $admin = $request->user('admin');

        if (! $admin instanceof Admin) {
            abort(403);
        }

        if (! Schema::hasTable('transaction_payment_confirmations') || ! Schema::hasColumn('transaction_payment_confirmations', 'payment_proof_path')) {
            return redirect()
                ->route('admin.transactions.show', $transaction)
                ->with('error', 'Jalankan migrasi konfirmasi pembayaran sebelum mengonfirmasi.');
        }

        if (! $confirmations->confirm($transaction, $admin, $decision, $reason)) {
            return redirect()
                ->route('admin.transactions.show', $transaction)
                ->with('error', 'Pesanan ini tidak menunggu konfirmasi pembayaran.');
        }

        return redirect()
            ->route('admin.transactions.show', $transaction)
            ->with('success', $success);
    }

    /**
     * Send a paid delivery order, or mark a pickup order ready.
     */
    public function ship(ShipTransactionRequest $request, string $transaction, TransactionFulfillment $fulfillment): RedirectResponse
    {
        $transaction = $this->transaction($transaction);

        $this->authorize('ship', $transaction);

        if ($transaction->fulfillment === CartFulfillment::Delivery && ! Schema::hasColumn('transactions', 'courier_name')) {
            return redirect()
                ->route('admin.transactions.show', $transaction)
                ->with('error', 'Jalankan migrasi kurir sebelum mengirim pesanan.');
        }

        $courierName = $transaction->fulfillment === CartFulfillment::Delivery
            ? (string) $request->validated('courier_name')
            : null;
        $courierPhone = $transaction->fulfillment === CartFulfillment::Delivery
            ? (string) $request->validated('courier_phone')
            : null;

        if (! $fulfillment->ship($transaction, $courierName, $courierPhone)) {
            return redirect()
                ->route('admin.transactions.show', $transaction)
                ->with('error', 'Pesanan ini belum siap dikirim.');
        }

        $success = $transaction->fulfillment === CartFulfillment::Pickup
            ? 'Pesanan ditandai siap diambil.'
            : 'Pesanan dikirim.';

        return redirect()
            ->route('admin.transactions.show', $transaction)
            ->with('success', $success);
    }

    /**
     * Mark a sent or ready-for-pickup order as finished.
     */
    public function finish(string $transaction, TransactionFulfillment $fulfillment): RedirectResponse
    {
        $transaction = $this->transaction($transaction);

        $this->authorize('finish', $transaction);

        if (! $fulfillment->finish($transaction)) {
            return redirect()
                ->route('admin.transactions.show', $transaction)
                ->with('error', 'Pesanan ini belum bisa ditandai selesai.');
        }

        return redirect()
            ->route('admin.transactions.show', $transaction)
            ->with('success', 'Pesanan ditandai selesai.');
    }

    private function transaction(string $orderNumber): Transaction
    {
        if (! Schema::hasTable('transactions')) {
            abort(404);
        }

        return Transaction::query()->where('order_number', $orderNumber)->firstOrFail();
    }

    private function paymentStatusLabel(TransactionStatus $status): string
    {
        return match ($status) {
            TransactionStatus::PendingPayment => 'Menunggu pembayaran',
            TransactionStatus::PendingConfirmation => 'Menunggu konfirmasi',
            TransactionStatus::PaymentRejected => 'Ditolak',
            TransactionStatus::PaymentConfirmed,
            TransactionStatus::Shipped,
            TransactionStatus::ReadyForPickup,
            TransactionStatus::Finished => 'Pembayaran dikonfirmasi',
        };
    }

    private function paymentStatusTone(TransactionStatus $status): string
    {
        return match ($status) {
            TransactionStatus::PendingPayment => 'amber',
            TransactionStatus::PendingConfirmation => 'sky',
            TransactionStatus::PaymentRejected => 'red',
            TransactionStatus::PaymentConfirmed,
            TransactionStatus::Shipped,
            TransactionStatus::ReadyForPickup,
            TransactionStatus::Finished => 'emerald',
        };
    }

    /**
     * Delivery has not started while payment is still waiting, rejected, or confirmed.
     */
    private function deliveryStatusLabel(Transaction $transaction): string
    {
        return match ($transaction->status) {
            TransactionStatus::PendingPayment,
            TransactionStatus::PendingConfirmation,
            TransactionStatus::PaymentRejected,
            TransactionStatus::PaymentConfirmed => 'Belum diproses',
            TransactionStatus::Shipped => 'Dikirim',
            TransactionStatus::ReadyForPickup => 'Siap diambil',
            TransactionStatus::Finished => 'Selesai',
        };
    }

    private function deliveryStatusTone(Transaction $transaction): string
    {
        return match ($transaction->status) {
            TransactionStatus::PendingPayment,
            TransactionStatus::PendingConfirmation,
            TransactionStatus::PaymentRejected,
            TransactionStatus::PaymentConfirmed => 'slate',
            TransactionStatus::Shipped,
            TransactionStatus::ReadyForPickup => 'teal',
            TransactionStatus::Finished => 'emerald',
        };
    }
}
