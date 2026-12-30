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
    }
}
