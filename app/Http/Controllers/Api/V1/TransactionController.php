<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetTransactionsRequest;
use App\Http\Requests\StoreTransactionRequest;
use App\Http\Resources\PaginatedResource;
use App\Http\Resources\TransactionResource;
use App\Models\Product;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use App\Http\Requests\RequestReturnRequest;
use App\Http\Requests\ReturnDecisionRequest;
use Illuminate\Support\Facades\Storage;

class TransactionController extends Controller
{
    private const TAX_RATE = 0.10;
    private const RELATIONS = ['customer', 'items.product.category', 'returnImages'];

    public function index(GetTransactionsRequest $request)
    {
        $transactions = $this->visibleTo($request)
            ->with(self::RELATIONS)
            ->search($request->search)
            ->when($request->customer_id, fn ($q, $id) => $q->where('customer_id', $id))
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->orderBy($request->sort_by ?? 'created_at', $request->sort_order ?? 'desc')
            ->paginate($request->limit ?? 10);

        return ApiResponse::success(
            new PaginatedResource($transactions, TransactionResource::class),
            'Transactions list'
        );
    }

    public function show(Request $request, string $id)
    {
        $transaction = $this->visibleTo($request)->with(self::RELATIONS)->find($id);

        return $transaction ? $this->respond($transaction, 'Transaction details') : $this->notFound();
    }

    public function store(StoreTransactionRequest $request)
    {
        $data = $request->validated();
        $user = $request->user();
        $address = $user->addresses()->findOrFail($data['address_id']);
        $shippingCost = config("shop.couriers.{$data['courier']}.cost");

        $transaction = DB::transaction(function () use ($data, $user, $address, $shippingCost) {
            $products = Product::whereIn('id', array_column($data['items'], 'product_id'))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $items = [];
            $subtotal = 0;

            foreach ($data['items'] as $index => $item) {
                $product = $products->get($item['product_id']);

                if (!$product || $product->stock < $item['quantity']) {
                    throw ValidationException::withMessages([
                        "items.{$index}.quantity" => 'Insufficient product stock.',
                    ]);
                }

                $lineTotal = round((float) $product->price * $item['quantity'], 2);
                $subtotal += $lineTotal;
                $items[] = [...$item, 'price' => $product->price, 'subtotal' => $lineTotal];
                $product->decrement('stock', $item['quantity']);
            }

            $tax = round($subtotal * self::TAX_RATE, 2);

            $transaction = Transaction::create([
                'code' => 'TRX-' . now()->format('Ymd') . '-' . Str::upper(Str::random(8)),
                'customer_id' => $user->customer->id,
                'subtotal' => $subtotal,
                'tax' => $tax,
                'shipping_cost' => $shippingCost,
                'total' => $subtotal + $tax + $shippingCost,
                'status' => 'menunggu_pembayaran',
                'payment_method' => $data['payment_method'],
                'courier' => $data['courier'],
                'shipping_address' => "{$address->recipient_name} ({$address->phone}), {$address->address}, {$address->city}, {$address->province} {$address->postal_code}",
            ]);

            $transaction->items()->createMany($items);

            return $transaction;
        });

        return $this->respond($transaction->load(self::RELATIONS), 'Order created', Response::HTTP_CREATED);
    }

    // Pembayaran dummy
    public function pay(Request $request, string $id)
    {
        $transaction = $this->visibleTo($request)->find($id);

        if (!$transaction) {
            return $this->notFound();
        }

        $updated = Transaction::whereKey($id)->where('status', 'menunggu_pembayaran')
            ->update(['status' => 'dibayar', 'paid_at' => now()]);

        return $updated
            ? $this->respond($transaction->fresh(self::RELATIONS), 'Payment successful')
            : $this->conflict('Order cannot be paid');
    }

    public function cancel(Request $request, string $id)
    {
        $transaction = $this->visibleTo($request)->find($id);

        if (!$transaction) {
            return $this->notFound();
        }

        $cancelled = DB::transaction(function () use ($transaction) {
            $updated = Transaction::whereKey($transaction->id)->where('status', 'menunggu_pembayaran')
                ->update(['status' => 'dibatalkan']);

            if ($updated) {
                foreach ($transaction->items as $item) {
                    Product::whereKey($item->product_id)->increment('stock', $item->quantity);
                }
            }

            return $updated;
        });

        return $cancelled
            ? $this->respond($transaction->fresh(self::RELATIONS), 'Order cancelled')
            : $this->conflict('Order cannot be cancelled');
    }

    // Admin dan pekerja
    public function updateStatus(Request $request, string $id)
    {
        $status = $request->validate(['status' => 'required|in:diproses,dikirim,sampai'])['status'];
        $previous = [
            'diproses' => 'dibayar',
            'dikirim' => 'diproses',
            'sampai' => 'dikirim',
        ][$status];

        $transaction = Transaction::find($id);

        if (!$transaction) {
            return $this->notFound();
        }

        $payload = ['status' => $status];
        if ($status === 'sampai') {
            $deliveredAt = now();
            $payload['delivered_at'] = $deliveredAt;
            $payload['auto_complete_at'] = $deliveredAt->copy()->addDays(3);
        }

        $updated = Transaction::whereKey($id)->where('status', $previous)->update($payload);

        return $updated
            ? $this->respond($transaction->fresh(self::RELATIONS), 'Status updated')
            : $this->conflict("Order must be '{$previous}' first");
    }

    // Customer hanya melihat miliknya sendiri
    private function visibleTo(Request $request)
    {
        $user = $request->user();

        return Transaction::query()->when(
            $user->role === 'customer',
            fn ($q) => $q->where('customer_id', $user->customer?->id)
        );
    }

    private function respond(Transaction $transaction, string $message, int $status = Response::HTTP_OK)
    {
        return ApiResponse::success(new TransactionResource($transaction), $message, $status);
    }

    private function notFound()
    {
        return ApiResponse::error(message: 'Transaction not found', status: Response::HTTP_NOT_FOUND);
    }

    private function conflict(string $message)
    {
        return ApiResponse::error(message: $message, status: Response::HTTP_CONFLICT);
    }

    // Customer: konfirmasi pesanan selesai
    public function complete(Request $request, string $id)
    {
        $transaction = $this->visibleTo($request)->find($id);

        if (!$transaction) {
            return $this->notFound();
        }

        $updated = Transaction::whereKey($id)
            ->where('status', 'sampai')
            ->update([
                'status' => 'selesai',
                'completed_at' => now(),
                'auto_complete_at' => null,
            ]);

        return $updated
            ? $this->respond($transaction->fresh(self::RELATIONS), 'Order completed')
            : $this->conflict('Only delivered orders can be completed');
    }

    // Customer: ajukan pengembalian barang + 1–5 foto bukti
    public function requestReturn(RequestReturnRequest $request, string $id)
    {
        $transaction = $this->visibleTo($request)->find($id);

        if (!$transaction) {
            return $this->notFound();
        }

        $data = $request->validated();
        $storedPaths = [];

        try {
            $ok = DB::transaction(function () use ($transaction, $data, $request, &$storedPaths) {
                $locked = Transaction::whereKey($transaction->id)->lockForUpdate()->first();

                if (!$locked || $locked->status !== 'sampai') {
                    return false;
                }

                foreach ($request->file('images', []) as $file) {
                    $path = $file->store('transaction_returns', 'public');
                    $storedPaths[] = $path;
                    $locked->returnImages()->create(['image_path' => $path]);
                }

                $locked->update([
                    'status' => 'pengembalian_diajukan',
                    'return_reason' => $data['return_reason'],
                    'return_requested_at' => now(),
                    'auto_complete_at' => null,
                ]);

                return true;
            });
        } catch (\Throwable $e) {
            foreach ($storedPaths as $path) {
                Storage::disk('public')->delete($path);
            }
            throw $e;
        }

        if (!$ok) {
            foreach ($storedPaths as $path) {
                Storage::disk('public')->delete($path);
            }
            return $this->conflict('Return can only be requested for delivered orders');
        }

        return $this->respond($transaction->fresh(self::RELATIONS), 'Return requested');
    }

    // Admin dan pekerja: setujui (opsi restock) atau tolak (tutup ke 'selesai')
    public function decideReturn(ReturnDecisionRequest $request, string $id)
    {
        $transaction = Transaction::find($id);

        if (!$transaction) {
            return $this->notFound();
        }

        $data = $request->validated();
        $restock = $request->boolean('restock');

        $ok = DB::transaction(function () use ($transaction, $data, $restock) {
            $locked = Transaction::whereKey($transaction->id)->lockForUpdate()->first();

            if (!$locked || $locked->status !== 'pengembalian_diajukan') {
                return false;
            }

            if ($data['action'] === 'approve') {
                $locked->update([
                    'status' => 'dikembalikan',
                    'return_note' => $data['return_note'] ?? null,
                    'returned_at' => now(),
                ]);

                if ($restock) {
                    foreach ($locked->items as $item) {
                        Product::whereKey($item->product_id)->increment('stock', $item->quantity);
                    }
                }
            } else {
                $locked->update([
                    'status' => 'selesai',
                    'return_note' => $data['return_note'],
                    'completed_at' => now(),
                ]);
            }

            return true;
        });

        return $ok
            ? $this->respond($transaction->fresh(self::RELATIONS), 'Return decision saved')
            : $this->conflict('No pending return request for this order');
    }
}
