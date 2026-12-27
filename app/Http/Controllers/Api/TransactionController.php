<?php

namespace App\Http\Controllers\Api;

use App\Enums\TransactionStatus;
use App\Http\Requests\Api\ShowTransactionRequest;
use App\Http\Requests\Api\UploadTransactionPaymentProofRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Transaction;
use App\Models\User;
use App\Support\PaymentConfirmation;
use App\Support\TransactionPayload;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

#[Group('Transactions')]
class TransactionController extends ApiController
{
    public function __construct(
        private TransactionPayload $payloads,
        private PaymentConfirmation $confirmations,
    ) {}

    /**
     * List the signed-in buyer's transactions.
     *
     * Requires the Sanctum bearer token and the API signature headers.
     * Newest orders are first. Open one with GET `/user/transactions/show?id=SJ-YYYYMMDD-####`.
     * `created_at` and `payment_deadline_at` are Asia/Jakarta timestamps.
     */
    public function index(Request $request): JsonResponse
    {
        $transactions = Transaction::query()
            ->where('user_id', $this->buyer($request)->id)
            ->latest()
            ->orderByDesc('id')
            ->get();

        return $this->success(
            data: [
                'transactions' => $transactions
                    ->map(fn (Transaction $transaction): array => $this->payloads->summary($transaction))
                    ->values()
                    ->all(),
            ],
            message: 'Transactions retrieved.',
        );
    }

    /**
     * Show one of the signed-in buyer's transactions.
     *
     * Send the buyer-facing transaction `id` (`SJ-YYYYMMDD-####`) as a query parameter. Another buyer's transaction returns 404.
     * The payment page uses `payable_amount`, `payment_deadline_at`, and `bank_accounts`.
     * `created_at` and `payment_deadline_at` are Asia/Jakarta timestamps. After the order is sent, `courier_name` and `courier_phone` are filled.
     */
    public function show(ShowTransactionRequest $request): JsonResponse
    {
        $transaction = Transaction::query()
            ->with($this->detailRelations())
            ->where('user_id', $this->buyer($request)->id)
            ->where('order_number', (string) $request->validated('id'))
            ->first();

        if (! $transaction instanceof Transaction) {
            abort(404);
        }

        return $this->success(
            data: $this->payloads->detail($transaction),
            message: 'Transaction retrieved.',
        );
    }

    /**
     * Upload the payment proof for one of the signed-in buyer's transactions.
     *
     * Send multipart `id` (`SJ-YYYYMMDD-####`) and `image`. **`image` is not part of the signature.** Sign only `id`.
     * The order moves to `pending_confirmation`. A proof can be replaced while waiting for confirmation, and a new proof can be uploaded after a rejection.
     * After admin confirmation, a new proof is rejected. Another buyer's transaction returns 404.
     */
    public function uploadPaymentProof(UploadTransactionPaymentProofRequest $request): JsonResponse
    {
        if (! Schema::hasTable('transaction_payment_confirmations') || ! Schema::hasColumn('transaction_payment_confirmations', 'payment_proof_path')) {
            $this->reject('Payment proof upload is not available.', 'image');
        }

        $image = $request->file('image');

        if (! $image instanceof UploadedFile) {
            $this->reject('The payment proof is required.', 'image');
        }

        $transaction = DB::transaction(function () use ($request, $image): Transaction {
            $transaction = Transaction::query()
                ->where('user_id', $this->buyer($request)->id)
                ->where('order_number', (string) $request->validated('id'))
                ->lockForUpdate()
                ->first();

            if (! $transaction instanceof Transaction) {
                abort(404);
            }

            if (! in_array($transaction->status, [
                TransactionStatus::PendingPayment,
                TransactionStatus::PendingConfirmation,
                TransactionStatus::PaymentRejected,
            ], true)) {
                $this->reject('This transaction cannot accept a payment proof.', 'id');
            }

            if (
                $transaction->status === TransactionStatus::PendingPayment
                && $transaction->payment_deadline_at !== null
                && $transaction->payment_deadline_at->lte(now())
            ) {
                $this->reject('The payment deadline has passed.', 'id');
            }

            return $this->confirmations->storeProof($transaction, $image)->load($this->detailRelations());
        });

        return $this->success(
            data: $this->payloads->detail($transaction),
            message: 'Payment proof uploaded.',
        );
    }

    private function buyer(Request $request): User
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        return $user;
    }

    /**
     * @return list<string>
     */
    private function detailRelations(): array
    {
        $relations = ['items'];

        if (Schema::hasTable('transaction_payment_confirmations')) {
            $relations[] = 'paymentConfirmations';
        }

        return $relations;
    }

    /**
     * @return never
     */
    private function reject(string $message, string $field): void
    {
        throw new HttpResponseException(ApiResponse::error($message, 422, [
            $field => [$message],
        ]));
    }
}
