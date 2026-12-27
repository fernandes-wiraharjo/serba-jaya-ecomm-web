<?php

namespace App\Http\Controllers\Api;

use App\Enums\TransactionStatus;
use App\Http\Requests\Api\ShowTransactionRequest;
use App\Http\Requests\Api\UploadTransactionPaymentProofRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Transaction;
use App\Models\User;
use App\Support\PaymentProofImage;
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
        private PaymentProofImage $proofs,
    ) {}

    /**
     * List the signed-in buyer's transactions.
     *
     * Requires the Sanctum bearer token and the API signature headers.
     * Newest orders are first. Open one with GET `/user/transactions/show?id=SJ-YYYYMMDD-####`.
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
     */
    public function show(ShowTransactionRequest $request): JsonResponse
    {
        $transaction = Transaction::query()
            ->with('items')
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
     * The order moves to `pending_confirmation`. A proof can be replaced until admin confirmation exists.
     * Another buyer's transaction returns 404.
     */
    public function uploadPaymentProof(UploadTransactionPaymentProofRequest $request): JsonResponse
    {
        if (! Schema::hasColumn('transactions', 'payment_proof_path')) {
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

            if (! in_array($transaction->status, [TransactionStatus::PendingPayment, TransactionStatus::PendingConfirmation], true)) {
                $this->reject('This transaction cannot accept a payment proof.', 'id');
            }

            if (
                $transaction->status === TransactionStatus::PendingPayment
                && $transaction->payment_deadline_at !== null
                && $transaction->payment_deadline_at->lte(now())
            ) {
                $this->reject('The payment deadline has passed.', 'id');
            }

            $stored = $this->proofs->store(
                $image,
                $transaction,
                $transaction->payment_proof_disk,
                $transaction->payment_proof_path,
            );

            $transaction->update([
                'status' => TransactionStatus::PendingConfirmation,
                'payment_proof_disk' => $stored['disk'],
                'payment_proof_path' => $stored['path'],
            ]);

            return $transaction->refresh()->load('items');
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
     * @return never
     */
    private function reject(string $message, string $field): void
    {
        throw new HttpResponseException(ApiResponse::error($message, 422, [
            $field => [$message],
        ]));
    }
}
