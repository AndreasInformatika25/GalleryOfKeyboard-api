<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetProductsRequest;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Requests\UpdateStockRequest;
use App\Http\Resources\PaginatedResource;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(GetProductsRequest $request)
    {
        $products = Product::with(['category', 'images'])
            ->search($request->search)
            ->when($request->product_category_id, fn ($q, $id) => $q->where('product_category_id', $id))
            ->when($request->filled('min_price'), fn ($q) => $q->where('price', '>=', $request->min_price))
            ->when($request->filled('max_price'), fn ($q) => $q->where('price', '<=', $request->max_price))
            ->when($request->boolean('low_stock'), fn ($q) => $q->where('stock', '<=', 5))
            ->orderBy($request->sort_by ?? 'created_at', $request->sort_order ?? 'desc')
            ->paginate($request->limit ?? 10);

        return ApiResponse::success(
            new PaginatedResource($products, ProductResource::class),
            'Products list'
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreProductRequest $request)
    {
        $data = $this->normalizeDescription($request->validated());

        $product = Product::create($data);
        $product->load(['category', 'images']);

        return ApiResponse::success(
            new ProductResource($product),
            'Product created successfully',
            Response::HTTP_CREATED
        );
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $product = Product::with(['category', 'images'])->find($id);

        if (!$product) {
            return ApiResponse::error(
                message: 'Product not found',
                status: Response::HTTP_NOT_FOUND
            );
        }

        return ApiResponse::success(
            new ProductResource($product),
            'Product details'
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProductRequest $request, string $id)
    {
        $product = Product::find($id);

        if (!$product) {
            return ApiResponse::error(
                message: 'Product not found',
                status: Response::HTTP_NOT_FOUND
            );
        }

        $data = $this->normalizeDescription($request->validated());

        $product->update($data);
        $product->load(['category', 'images']);

        return ApiResponse::success(
            new ProductResource($product),
            'Product updated successfully'
        );
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $product = Product::find($id);

        if (!$product) {
            return ApiResponse::error(
                message: 'Product not found',
                status: Response::HTTP_NOT_FOUND
            );
        }

        if ($product->transactionItems()->exists()) {
            return ApiResponse::error(
                message: 'Product cannot be deleted because it has transactions',
                status: Response::HTTP_CONFLICT
            );
        }

        $imagePaths = $product->images()->pluck('image_path')->all();
        if ($product->image) {
            $imagePaths[] = $product->image;
        }
        $product->delete();

        foreach (array_unique($imagePaths) as $path) {
            Storage::disk('public')->delete($path);
        }

        return ApiResponse::success(null, 'Product deleted successfully');
    }

    public function options(GetProductsRequest $request)
    {
        $products = Product::select('id', 'image', 'name', 'price', 'stock')
            ->search($request->search)
            ->when($request->product_category_id, function ($query, $categoryId) {
                $query->where('product_category_id', $categoryId);
            })
            ->orderBy('name')
            ->get();

        return ApiResponse::success(
            ProductResource::collection($products),
            'Products list'
        );
    }

    public function updateStock(UpdateStockRequest $request, string $id)
    {
        $product = Product::find($id);

        if (!$product) {
            return ApiResponse::error(message: 'Product not found', status: Response::HTTP_NOT_FOUND);
        }

        $product->update($request->validated());
        $product->load(['category', 'images']);

        return ApiResponse::success(new ProductResource($product), 'Stock updated successfully');
    }

    /**
     * Rapikan line ending ke LF (\n) tanpa menghapus enter di dalam teks.
     */
    private function normalizeDescription(array $data): array
    {
        if (array_key_exists('description', $data) && is_string($data['description'])) {
            $normalized = str_replace(["\r\n", "\r"], "\n", $data['description']);
            $trimmed = trim($normalized);
            $data['description'] = $trimmed === '' ? null : $trimmed;
        }

        return $data;
    }
}