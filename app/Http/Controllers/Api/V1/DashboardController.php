<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    private const PAID = ['dibayar', 'diproses', 'dikirim', 'sampai', 'pengembalian_diajukan', 'selesai'];
    private const ALLOWED_RANGES = ['1m', '3m', '6m', '12m'];
    private const MONTH_LABELS = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    public function index(Request $request)
    {
        $range = $request->query('range', '6m');
        if (!in_array($range, self::ALLOWED_RANGES, true)) {
            $range = '6m';
        }

        // Data 7 hari terakhir (kompatibel dengan kontrak awal)
        $recentPaid = Transaction::whereIn('status', self::PAID)
            ->whereNotNull('paid_at')
            ->where('paid_at', '>=', now()->subDays(6)->startOfDay())
            ->get(['paid_at', 'total'])
            ->groupBy(fn ($tx) => $tx->paid_at->toDateString());

        $dailySales = collect(range(6, 0))->map(function ($day) use ($recentPaid) {
            $date = now()->subDays($day)->toDateString();
            $rows = $recentPaid->get($date, collect());

            return [
                'date' => $date,
                'orders' => $rows->count(),
                'revenue' => round((float) $rows->sum('total'), 2),
            ];
        })->values();

        // Series grafik + indikator tren sesuai pilihan range
        $salesAnalytics = $range === '1m'
            ? $this->buildDailyRange()
            : $this->buildMonthlyRange((int) rtrim($range, 'm'));

        $topProducts = TransactionItem::whereHas('transaction', fn ($q) => $q->whereIn('status', self::PAID))
            ->selectRaw('product_id, SUM(quantity) as sold')
            ->groupBy('product_id')
            ->orderByDesc('sold')
            ->limit(5)
            ->with('product:id,name')
            ->get()
            ->map(fn ($item) => [
                'name' => $item->product?->name ?? 'Produk Dihapus',
                'sold' => (int) $item->sold,
            ])
            ->values();

        return ApiResponse::success([
            'range' => $range,
            'summary' => [
                'total_products' => Product::count(),
                'total_customers' => Customer::count(),
                'total_employees' => User::where('role', 'pekerja')->count(),
                'total_orders' => Transaction::count(),
                'total_revenue' => round((float) Transaction::whereIn('status', self::PAID)->sum('total'), 2),
            ],
            'sales_series' => $salesAnalytics['series'],
            'sales_summary' => $salesAnalytics['summary'],
            'trend' => $salesAnalytics['trend'],
            'orders_by_status' => Transaction::selectRaw('status, COUNT(*) as jumlah')
                ->groupBy('status')
                ->pluck('jumlah', 'status'),
            'daily_sales' => $dailySales,
            'top_products' => $topProducts,
            'low_stock' => Product::where('stock', '<=', 5)
                ->orderBy('stock')
                ->get(['id', 'name', 'stock']),
        ], 'Dashboard data');
    }

    private function buildDailyRange(): array
    {
        $currentStart = now()->subDays(29)->startOfDay();
        $currentEnd = now()->endOfDay();
        $prevStart = now()->subDays(59)->startOfDay();
        $prevEnd = now()->subDays(30)->endOfDay();

        $transactions = Transaction::whereIn('status', self::PAID)
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$prevStart, $currentEnd])
            ->get(['paid_at', 'total']);

        $currentGrouped = $transactions
            ->filter(fn ($tx) => $tx->paid_at->gte($currentStart))
            ->groupBy(fn ($tx) => $tx->paid_at->toDateString());

        $prevRevenue = (float) $transactions
            ->filter(fn ($tx) => $tx->paid_at->between($prevStart, $prevEnd))
            ->sum('total');

        $series = collect(range(29, 0))->map(function ($dayAgo) use ($currentGrouped) {
            $dt = now()->subDays($dayAgo);
            $key = $dt->toDateString();
            $rows = $currentGrouped->get($key, collect());

            return [
                'period' => $key,
                'label' => $dt->format('d') . ' ' . self::MONTH_LABELS[$dt->month],
                'orders' => $rows->count(),
                'revenue' => round((float) $rows->sum('total'), 2),
            ];
        })->values();

        $periodRevenue = round((float) $series->sum('revenue'), 2);
        $periodOrders = (int) $series->sum('orders');

        return [
            'series' => $series,
            'summary' => [
                'period_revenue' => $periodRevenue,
                'period_orders' => $periodOrders,
                'avg_per_bucket' => round($periodRevenue / 30, 2),
                'bucket_unit' => 'hari',
            ],
            'trend' => $this->computeTrend($periodRevenue, $prevRevenue, 'vs 30 hari sebelumnya'),
        ];
    }

    private function buildMonthlyRange(int $months): array
    {
        $start = now()->startOfMonth()->subMonths($months - 1);
        $end = now()->endOfMonth();

        $grouped = Transaction::whereIn('status', self::PAID)
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$start, $end])
            ->get(['paid_at', 'total'])
            ->groupBy(fn ($tx) => $tx->paid_at->format('Y-m'));

        $series = collect(range($months - 1, 0))->map(function ($monthsAgo) use ($grouped) {
            $dt = now()->startOfMonth()->subMonths($monthsAgo);
            $key = $dt->format('Y-m');
            $rows = $grouped->get($key, collect());

            return [
                'period' => $key,
                'label' => self::MONTH_LABELS[$dt->month] . ' ' . $dt->format('y'),
                'orders' => $rows->count(),
                'revenue' => round((float) $rows->sum('total'), 2),
            ];
        })->values();

        $currentMonthKey = now()->format('Y-m');
        $prevMonthDt = now()->startOfMonth()->subMonth();
        $prevMonthKey = $prevMonthDt->format('Y-m');

        $currentMonthRevenue = (float) ($grouped->get($currentMonthKey, collect())->sum('total'));
        $prevMonthRevenue = (float) ($grouped->get($prevMonthKey, collect())->sum('total'));

        $periodRevenue = round((float) $series->sum('revenue'), 2);
        $periodOrders = (int) $series->sum('orders');
        $comparisonLabel = 'vs ' . self::MONTH_LABELS[$prevMonthDt->month] . ' ' . $prevMonthDt->format('Y');

        return [
            'series' => $series,
            'summary' => [
                'period_revenue' => $periodRevenue,
                'period_orders' => $periodOrders,
                'avg_per_bucket' => round($periodRevenue / $months, 2),
                'bucket_unit' => 'bulan',
            ],
            'trend' => $this->computeTrend($currentMonthRevenue, $prevMonthRevenue, $comparisonLabel),
        ];
    }

    private function computeTrend(float $current, float $previous, string $comparisonLabel): array
    {
        if ($previous == 0.0 && $current == 0.0) {
            $direction = 'flat';
            $percentage = 0.0;
        } elseif ($previous == 0.0 && $current > 0.0) {
            $direction = 'up';
            $percentage = null;
        } else {
            $percentage = round((($current - $previous) / $previous) * 100, 1);
            $direction = $percentage > 2 ? 'up' : ($percentage < -2 ? 'down' : 'flat');
        }

        return [
            'direction' => $direction, // 'up' | 'down' | 'flat'
            'percentage' => $percentage,
            'current_revenue' => round($current, 2),
            'previous_revenue' => round($previous, 2),
            'comparison_label' => $comparisonLabel,
        ];
    }
}
