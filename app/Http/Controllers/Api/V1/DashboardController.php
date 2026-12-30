<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;

class DashboardController extends Controller
{
    private const PAID = ['dibayar', 'diproses', 'dikirim', 'selesai'];

    public function index()
    {
        $sales = Transaction::whereIn('status', self::PAID)
            ->where('paid_at', '>=', now()->subDays(6)->startOfDay())
            ->selectRaw('DATE(paid_at) as date, COUNT(*) as orders, SUM(total) as revenue')
            ->groupBy('date')
            ->get()
            ->keyBy('date');

        $dailySales = collect(range(6, 0))->map(function ($day) use ($sales) {
            $date = now()->subDays($day)->toDateString();
            $row = $sales->get($date);

            return [
                'date' => $date,
                'orders' => (int) ($row?->orders ?? 0),
                'revenue' => (float) ($row?->revenue ?? 0),
            ];
        });

        $topProducts = TransactionItem::whereHas('transaction', fn ($q) => $q->whereIn('status', self::PAID))
            ->selectRaw('product_id, SUM(quantity) as sold')
            ->groupBy('product_id')
            ->orderByDesc('sold')
            ->limit(5)
            ->with('product:id,name')
            ->get()
            ->map(fn ($item) => ['name' => $item->product->name, 'sold' => (int) $item->sold]);

        return ApiResponse::success([
            'summary' => [
                'total_products' => Product::count(),
                'total_customers' => Customer::count(),
                'total_employees' => User::where('role', 'pekerja')->count(),
                'total_orders' => Transaction::count(),
                'total_revenue' => (float) Transaction::whereIn('status', self::PAID)->sum('total'),
            ],
            'orders_by_status' => Transaction::selectRaw('status, COUNT(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status'),
            'daily_sales' => $dailySales,
            'top_products' => $topProducts,
            'low_stock' => Product::where('stock', '<=', 5)->orderBy('stock')->get(['id', 'name', 'stock']),
        ], 'Dashboard data');
    }
}
