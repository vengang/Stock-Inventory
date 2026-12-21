<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockTransaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function stock(Request $request)
    {
        $validated = $request->validate([
            'period' => ['sometimes', Rule::in(['daily', 'monthly', 'yearly'])],
            'date' => ['sometimes', 'date'],
            'month' => ['sometimes', 'integer', 'min:1', 'max:12'],
            'year' => ['sometimes', 'integer', 'min:2000', 'max:2100'],
            'threshold' => ['sometimes', 'integer', 'min:0', 'max:1000'],
        ]);

        $period = $validated['period'] ?? 'daily';
        $threshold = (int) ($validated['threshold'] ?? 5);
        $now = Carbon::now();

        if ($period === 'yearly') {
            $year = (int) ($validated['year'] ?? $now->year);
            $month = null;
            $start = Carbon::create($year, 1, 1)->startOfYear();
            $end = $start->copy()->endOfYear();
            $label = (string) $year;
        } elseif ($period === 'monthly') {
            $year = (int) ($validated['year'] ?? $now->year);
            $month = (int) ($validated['month'] ?? $now->month);
            $start = Carbon::create($year, $month, 1)->startOfMonth();
            $end = $start->copy()->endOfMonth();
            $label = $start->format('F Y');
        } else {
            $anchor = isset($validated['date'])
                ? Carbon::parse($validated['date'])
                : $now->copy();
            $year = $anchor->year;
            $month = $anchor->month;
            $start = $anchor->copy()->startOfDay();
            $end = $anchor->copy()->endOfDay();
            $label = $start->toDateString();
        }

        $transactions = StockTransaction::with(['product.category', 'creator'])
            ->whereBetween('created_at', [$start, $end])
            ->orderByDesc('created_at')
            ->get();

        $stockIn = $transactions->where('type', 'IN');
        $stockOut = $transactions->where('type', 'OUT');

        $totalInQty = (int) $stockIn->sum('quantity');
        $totalOutQty = (int) $stockOut->sum('quantity');
        $totalInValue = round((float) $stockIn->sum(
            fn (StockTransaction $tx) => $tx->quantity * (float) ($tx->product?->price ?? 0)
        ), 2);
        $totalOutValue = round((float) $stockOut->sum(
            fn (StockTransaction $tx) => $tx->quantity * (float) ($tx->product?->price ?? 0)
        ), 2);

        $outOfStockCount = Product::where('quantity', '<=', 0)->count();
        $lowStockCount = Product::where('quantity', '>', 0)
            ->where('quantity', '<=', $threshold)
            ->count();

        $breakdown = $this->buildBreakdown($period, $start, $transactions);
        $topProducts = $this->buildTopProducts($transactions);

        return response()->json([
            'period' => $period,
            'label' => $label,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'date' => $period === 'daily' ? $start->toDateString() : null,
            'month' => $month,
            'year' => $year,
            'threshold' => $threshold,
            'summary' => [
                'total_transactions' => $transactions->count(),
                'stock_in_count' => $stockIn->count(),
                'stock_out_count' => $stockOut->count(),
                'total_in_quantity' => $totalInQty,
                'total_out_quantity' => $totalOutQty,
                'net_quantity' => $totalInQty - $totalOutQty,
                'stock_in_value' => $totalInValue,
                'stock_out_value' => $totalOutValue,
                'low_stock_count' => $lowStockCount,
                'out_of_stock_count' => $outOfStockCount,
            ],
            'breakdown' => $breakdown,
            'top_products' => $topProducts,
            'transactions' => $transactions->take(50)->values(),
        ]);
    }

    /**
     * @param  Collection<int, StockTransaction>  $transactions
     * @return array<int, array<string, mixed>>
     */
    private function buildBreakdown(string $period, Carbon $start, Collection $transactions): array
    {
        if ($period === 'yearly') {
            $grouped = $transactions->groupBy(fn (StockTransaction $tx) => $tx->created_at->format('Y-m'));
            $items = [];
            for ($m = 1; $m <= 12; $m++) {
                $monthDate = Carbon::create($start->year, $m, 1);
                $key = $monthDate->format('Y-m');
                $bucket = $grouped->get($key, collect());
                $items[] = $this->formatBucket($key, $monthDate->format('M'), $bucket);
            }

            return $items;
        }

        if ($period === 'monthly') {
            $grouped = $transactions->groupBy(fn (StockTransaction $tx) => $tx->created_at->format('Y-m-d'));

            return $grouped
                ->sortKeys()
                ->map(function (Collection $bucket, string $key) {
                    $dayLabel = Carbon::parse($key)->format('d M');

                    return $this->formatBucket($key, $dayLabel, $bucket);
                })
                ->values()
                ->all();
        }

        // Daily breakdown grouped by hour
        $grouped = $transactions->groupBy(fn (StockTransaction $tx) => $tx->created_at->format('H'));

        return $grouped
            ->sortKeys()
            ->map(function (Collection $bucket, string $hour) {
                return $this->formatBucket($hour, "{$hour}:00", $bucket);
            })
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, StockTransaction>  $bucket
     * @return array<string, mixed>
     */
    private function formatBucket(string $key, string $label, Collection $bucket): array
    {
        $inBucket = $bucket->where('type', 'IN');
        $outBucket = $bucket->where('type', 'OUT');
        $inQty = (int) $inBucket->sum('quantity');
        $outQty = (int) $outBucket->sum('quantity');

        return [
            'key' => $key,
            'label' => $label,
            'transactions_count' => $bucket->count(),
            'in_quantity' => $inQty,
            'out_quantity' => $outQty,
            'net_quantity' => $inQty - $outQty,
            'in_value' => round((float) $inBucket->sum(
                fn (StockTransaction $tx) => $tx->quantity * (float) ($tx->product?->price ?? 0)
            ), 2),
            'out_value' => round((float) $outBucket->sum(
                fn (StockTransaction $tx) => $tx->quantity * (float) ($tx->product?->price ?? 0)
            ), 2),
        ];
    }

    /**
     * @param  Collection<int, StockTransaction>  $transactions
     * @return array<int, array<string, mixed>>
     */
    private function buildTopProducts(Collection $transactions): array
    {
        return $transactions
            ->groupBy('product_id')
            ->map(function (Collection $group) {
                /** @var StockTransaction $first */
                $first = $group->first();
                $product = $first->product;
                $price = (float) ($product?->price ?? 0);
                $inQty = (int) $group->where('type', 'IN')->sum('quantity');
                $outQty = (int) $group->where('type', 'OUT')->sum('quantity');

                return [
                    'product_id' => $first->product_id,
                    'name' => $product?->name ?? "Product #{$first->product_id}",
                    'brand' => $product?->brand ?? '',
                    'model' => $product?->model ?? '',
                    'sku' => $product?->sku ?? '',
                    'img_url' => $product?->img_url,
                    'current_quantity' => (int) ($product?->quantity ?? 0),
                    'in_quantity' => $inQty,
                    'out_quantity' => $outQty,
                    'in_value' => round($inQty * $price, 2),
                    'out_value' => round($outQty * $price, 2),
                ];
            })
            ->sortByDesc(fn (array $item) => $item['in_quantity'] + $item['out_quantity'])
            ->values()
            ->all();
    }
}
