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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class TransactionController extends Controller
{
    private const TAX_RATE = 0.10; // Adjust to your business tax rate (e.g. 0.00 for no tax)

    /**
     * Display a listing of the resource.
     */
    public function index(GetTransactionsRequest $request)
    {
        try {
            $transactions = Transaction::with(['customer', 'items.product'])
                ->search($request->search)
                ->when($request->customer_id, function ($query, $customerId) {
                    $query->where('customer_id', $customerId);
                })
                ->latest()
                ->paginate($request->limit ?? 10);

            return ApiResponse::success(
                new PaginatedResource($transactions, TransactionResource::class),
                'Transactions list'
            );
        } catch (Throwable $e) {
            Log::error('Failed to fetch transactions', [
                'error' => $e->getMessage(),
            ]);

            return ApiResponse::error(
                message: 'Failed to retrieve transactions',
                status: Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreTransactionRequest $request)
    {
        DB::beginTransaction();

        try {
            $data = $request->validated();

            $productIds = collect($data['items'])
                ->pluck('product_id')
                ->sort()
                ->values();

            $products = Product::whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $stockErrors = [];
            $itemsData = [];
            $subtotal = 0;

            foreach ($data['items'] as $index => $item) {
                $product = $products->get($item['product_id']);

                if (!$product) {
                    $stockErrors["items.{$index}.product_id"][] = 'Product not found.';
                    continue;
                }

                if ($product->stock < $item['quantity']) {
                    $stockErrors["items.{$index}.quantity"][] =
                        "Insufficient stock for {$product->name}. Available: {$product->stock}, requested: {$item['quantity']}.";
                    continue;
                }

                $price = (float) (string) $product->price;
                $itemSubtotal = round($price * $item['quantity'], 2);
                $subtotal += $itemSubtotal;

                $itemsData[] = [
                    'product' => $product,
                    'product_id' => $product->id,
                    'price' => $price,
                    'quantity' => $item['quantity'],
                    'subtotal' => $itemSubtotal,
                ];
            }

            if (!empty($stockErrors)) {
                DB::rollBack();

                return ApiResponse::error(
                    message: 'Insufficient product stock',
                    status: Response::HTTP_UNPROCESSABLE_ENTITY,
                    errors: $stockErrors
                );
            }

            $subtotal = round($subtotal, 2);
            $tax = round($subtotal * self::TAX_RATE, 2);
            $total = round($subtotal + $tax, 2);

            $transaction = Transaction::create([
                'code' => $this->generateCode(),
                'customer_id' => $data['customer_id'],
                'subtotal' => $subtotal,
                'tax' => $tax,
                'total' => $total,
            ]);

            foreach ($itemsData as $itemData) {
                $transaction->items()->create([
                    'product_id' => $itemData['product_id'],
                    'price' => $itemData['price'],
                    'quantity' => $itemData['quantity'],
                    'subtotal' => $itemData['subtotal'],
                ]);

                $itemData['product']->decrement('stock', $itemData['quantity']);
            }

            DB::commit();

            $transaction->load(['customer', 'items.product.category']);

            return ApiResponse::success(
                new TransactionResource($transaction),
                'Transaction created successfully',
                Response::HTTP_CREATED
            );
        } catch (Throwable $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            Log::error('Failed to create transaction', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return ApiResponse::error(
                message: 'Failed to create transaction',
                status: Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try {
            $transaction = Transaction::with(['customer', 'items.product.category'])->find($id);

            if (!$transaction) {
                return ApiResponse::error(
                    message: 'Transaction not found',
                    status: Response::HTTP_NOT_FOUND
                );
            }

            return ApiResponse::success(
                new TransactionResource($transaction),
                'Transaction details'
            );
        } catch (Throwable $e) {
            Log::error('Failed to fetch transaction details', [
                'transaction_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return ApiResponse::error(
                message: 'Failed to retrieve transaction details',
                status: Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    private function generateCode(): string
    {
        do {
            $code = 'TRX-' . now()->format('Ymd') . '-' . Str::upper(Str::random(6));
        } while (Transaction::where('code', $code)->exists());

        return $code;
    }
}
