<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\ShowTransactionRequest;
use App\Models\Transaction;
use App\Models\User;
use App\Support\TransactionPayload;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[Group('Transactions')]
class TransactionController extends ApiController
{
    public function __construct(
        private TransactionPayload $payloads,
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

    private function buyer(Request $request): User
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        return $user;
    }
}
