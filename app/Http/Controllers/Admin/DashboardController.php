<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TransactionStatus;
use App\Http\Controllers\Controller;
use App\Models\GfCategoryImage;
use App\Models\GfProduct;
use App\Models\Transaction;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Number;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the admin dashboard with purchase chart and to-do tasks.
     */
    public function index(): View
    {
        $this->authorize('viewAny', GfProduct::class);
        $this->authorize('viewAny', Transaction::class);

        $purchaseChart = $this->purchaseChart();

        return view('admin.dashboard', [
            'todoTasks' => $this->todoTasks(),
            'purchaseChart' => $purchaseChart,
            'rupiah' => fn (int $amount): string => 'Rp '.Number::format($amount, locale: 'id'),
        ]);
    }

    private function missingProductCount(): int
    {
        if (! Schema::hasTable('gf_products') || ! Schema::hasTable('gf_product_details')) {
            return 0;
        }

        return GfProduct::query()
            ->whereDoesntHave('detail', function ($query): void {
                $query->whereNotNull('image_path')->where('image_path', '!=', '');
            })
            ->count();
    }

    private function missingCategoryCount(): int
    {
        if (! Schema::hasTable('gf_products') || ! Schema::hasTable('gf_category_images')) {
            return 0;
        }

        $photographed = GfCategoryImage::query()
            ->whereNotNull('image_path')
            ->where('image_path', '!=', '')
            ->pluck('group_id');

        $categories = GfProduct::query()
            ->where('group_name', '!=', '');

        if ($photographed->isNotEmpty()) {
            $categories->whereNotIn('group_id', $photographed);
        }

        return (int) $categories->distinct()->count('group_id');
    }

    /**
     * @return list<array{label: string, count: int, href: string}>
     */
    private function todoTasks(): array
    {
        return [
            [
                'label' => 'Foto produk',
                'count' => $this->missingProductCount(),
                'href' => route('admin.products.index'),
            ],
            [
                'label' => 'Foto kategori',
                'count' => $this->missingCategoryCount(),
                'href' => route('admin.categories.index'),
            ],
            [
                'label' => 'Transaksi perlu tindakan',
                'count' => $this->adminActionTransactionCount(),
                'href' => route('admin.transactions.index'),
            ],
        ];
    }

    /**
     * Orders waiting on admin: confirm payment, ship or ready pickup, or finish.
     */
    private function adminActionTransactionCount(): int
    {
        if (! Schema::hasTable('transactions')) {
            return 0;
        }

        return Transaction::query()
            ->whereIn('status', [
                TransactionStatus::PendingConfirmation,
                TransactionStatus::PaymentConfirmed,
                TransactionStatus::Shipped,
                TransactionStatus::ReadyForPickup,
            ])
            ->count();
    }

    /**
     * Paid purchases for the last 14 shop days, grouped by Jakarta date.
     *
     * @return array{days: list<array{label: string, amount: int, count: int, height: int}>, total_amount: int, total_count: int}
     */
    private function purchaseChart(): array
    {
        $today = CarbonImmutable::now('Asia/Jakarta')->startOfDay();
        $start = $today->subDays(13);
        $days = [];

        for ($offset = 0; $offset < 14; $offset++) {
            $day = $start->addDays($offset);
            $days[$day->toDateString()] = [
                'label' => $day->locale('id')->translatedFormat('j M'),
                'amount' => 0,
                'count' => 0,
                'height' => 0,
            ];
        }

        if (Schema::hasTable('transactions')) {
            Transaction::query()
                ->select(['id', 'created_at', 'payable_amount'])
                ->whereIn('status', [
                    TransactionStatus::PaymentConfirmed,
                    TransactionStatus::Shipped,
                    TransactionStatus::ReadyForPickup,
                    TransactionStatus::Finished,
                ])
                ->where('created_at', '>=', $start->utc())
                ->where('created_at', '<=', $today->endOfDay()->utc())
                ->get()
                ->each(function (Transaction $transaction) use (&$days): void {
                    $key = $transaction->createdAtInJakarta()?->toDateString();

                    if ($key === null || ! isset($days[$key])) {
                        return;
                    }

                    $days[$key]['amount'] += $transaction->payable_amount;
                    $days[$key]['count']++;
                });
        }

        $peak = max(1, ...array_map(
            fn (array $day): int => $day['amount'],
            array_values($days),
        ));

        $series = [];
        $totalAmount = 0;
        $totalCount = 0;

        foreach ($days as $day) {
            $day['height'] = (int) round(($day['amount'] / $peak) * 100);
            $series[] = $day;
            $totalAmount += $day['amount'];
            $totalCount += $day['count'];
        }

        return [
            'days' => $series,
            'total_amount' => $totalAmount,
            'total_count' => $totalCount,
        ];
    }
}
