<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;

class ShopSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            'Keyboard' => [['Keyboard TKL 87 Merah', 450000, 15], ['Keyboard 75% Wireless', 850000, 8], ['Keyboard Full Size RGB', 725000, 3]],
            'Keycaps' => [['Keycaps PBT Retro', 250000, 30], ['Keycaps ABS Pastel', 180000, 4]],
            'Switch' => [['Switch Linear 35 pcs', 150000, 50], ['Switch Tactile 35 pcs', 165000, 25]],
        ];

        $products = collect();

        foreach ($catalog as $categoryName => $items) {
            $category = ProductCategory::firstOrCreate(
                ['name' => $categoryName],
                ['description' => "Kategori {$categoryName}"]
            );

            foreach ($items as [$name, $price, $stock]) {
                $products->push(Product::firstOrCreate(
                    ['name' => $name],
                    ['product_category_id' => $category->id, 'price' => $price, 'stock' => $stock]
                ));
            }
        }

        $buyers = collect(['Andi Saputra', 'Budi Santoso', 'Citra Lestari'])->map(function ($name, $i) {
            $user = User::firstOrCreate(
                ['email' => 'customer' . ($i + 1) . '@toko.com'],
                ['name' => $name, 'password' => 'password', 'role' => 'customer']
            );

            $user->customer()->firstOrCreate([], ['name' => $name, 'phone' => '08120000000' . $i]);

            return $user->load('customer');
        });

        $statuses = ['selesai', 'selesai', 'dikirim', 'diproses', 'dibayar', 'menunggu_pembayaran'];

        foreach ($statuses as $i => $status) {
            $product = $products[$i];
            $date = now()->subDays(6 - $i);
            $subtotal = (float) $product->price * 2;
            $tax = round($subtotal * 0.10, 2);

            $transaction = Transaction::firstOrCreate(
                ['code' => 'TRX-DEMO-' . ($i + 1)],
                [
                    'customer_id' => $buyers[$i % 3]->customer->id,
                    'subtotal' => $subtotal,
                    'tax' => $tax,
                    'shipping_cost' => 15000,
                    'total' => $subtotal + $tax + 15000,
                    'status' => $status,
                    'payment_method' => 'qris',
                    'courier' => 'reguler',
                    'shipping_address' => 'Jl. Data Contoh No. 1, Tangerang, Banten',
                    'paid_at' => $status === 'menunggu_pembayaran' ? null : $date,
                ]
            );

            if ($transaction->wasRecentlyCreated) {
                $transaction->items()->create([
                    'product_id' => $product->id,
                    'price' => $product->price,
                    'quantity' => 2,
                    'subtotal' => $subtotal,
                ]);
                $transaction->forceFill(['created_at' => $date])->save();
            }
        }

        // Data historis 12 bulan untuk demo grafik tren penjualan (idempotent)
        $monthlyPlan = [
            11 => [[0, 1], [3, 2]],
            10 => [[1, 1], [5, 3], [3, 1]],
            9  => [[2, 1], [6, 2]],
            8  => [[0, 2], [4, 2], [5, 2]],
            7  => [[1, 2], [3, 2]],
            6  => [[0, 1], [2, 1], [6, 2], [4, 1]],
            5  => [[1, 1], [5, 3]],
            4  => [[0, 2], [1, 1], [3, 2]],
            3  => [[2, 2], [4, 2], [5, 2]],
            2  => [[1, 1], [6, 2]],
            1  => [[0, 2], [1, 1], [3, 1]],
        ];

        $couriers = ['reguler' => 15000, 'express' => 25000, 'same_day' => 40000];
        $courierKeys = array_keys($couriers);
        $paymentKeys = ['qris', 'va_bca'];

        foreach ($monthlyPlan as $monthsAgo => $orders) {
            foreach ($orders as $idx => [$productIdx, $qty]) {
                $product = $products[$productIdx % $products->count()];
                $date = now()->startOfMonth()->subMonths($monthsAgo)->addDays(5 + ($idx * 5))->setTime(14, 15);
                $subtotal = (float) $product->price * $qty;
                $tax = round($subtotal * 0.10, 2);
                $courier = $courierKeys[($monthsAgo + $idx) % count($courierKeys)];
                $shippingCost = $couriers[$courier];
                $code = 'TRX-HIST-M' . str_pad((string) $monthsAgo, 2, '0', STR_PAD_LEFT) . '-' . ($idx + 1);

                $transaction = Transaction::firstOrCreate(
                    ['code' => $code],
                    [
                        'customer_id' => $buyers[($monthsAgo + $idx) % $buyers->count()]->customer->id,
                        'subtotal' => $subtotal,
                        'tax' => $tax,
                        'shipping_cost' => $shippingCost,
                        'total' => $subtotal + $tax + $shippingCost,
                        'status' => 'selesai',
                        'payment_method' => $paymentKeys[$idx % count($paymentKeys)],
                        'courier' => $courier,
                        'shipping_address' => 'Jl. Historis Contoh No. ' . ($idx + 1) . ', Tangerang, Banten',
                        'paid_at' => $date,
                    ]
                );

                if ($transaction->wasRecentlyCreated) {
                    $transaction->items()->create([
                        'product_id' => $product->id,
                        'price' => $product->price,
                        'quantity' => $qty,
                        'subtotal' => $subtotal,
                    ]);
                    $transaction->forceFill(['created_at' => $date, 'updated_at' => $date])->save();
                }
            }
        }

        // Tambahan transaksi bulan ini di luar 7 hari terakhir (agar grafik 1B / 30 hari terisi)
        foreach ([[1, 1, 12], [3, 2, 18], [5, 2, 23]] as $idx => [$productIdx, $qty, $daysAgo]) {
            $product = $products[$productIdx % $products->count()];
            $date = now()->subDays($daysAgo)->setTime(11, 30);
            $subtotal = (float) $product->price * $qty;
            $tax = round($subtotal * 0.10, 2);
            $code = 'TRX-HIST-CUR-' . ($idx + 1);

            $transaction = Transaction::firstOrCreate(
                ['code' => $code],
                [
                    'customer_id' => $buyers[$idx % $buyers->count()]->customer->id,
                    'subtotal' => $subtotal,
                    'tax' => $tax,
                    'shipping_cost' => 15000,
                    'total' => $subtotal + $tax + 15000,
                    'status' => 'selesai',
                    'payment_method' => 'qris',
                    'courier' => 'reguler',
                    'shipping_address' => 'Jl. Historis Bulan Ini No. ' . ($idx + 1) . ', Tangerang, Banten',
                    'paid_at' => $date,
                ]
            );

            if ($transaction->wasRecentlyCreated) {
                $transaction->items()->create([
                    'product_id' => $product->id,
                    'price' => $product->price,
                    'quantity' => $qty,
                    'subtotal' => $subtotal,
                ]);
                $transaction->forceFill(['created_at' => $date, 'updated_at' => $date])->save();
            }
        }
    }
}
