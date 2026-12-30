<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\UploadProductImageRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class ProductImageController extends Controller
{
    public function store(UploadProductImageRequest $request, string $id)
    {
        $product = Product::find($id);

        if (!$product) {
            return ApiResponse::error(
                message: 'Product not found',
                status: Response::HTTP_NOT_FOUND
            );
        }

        $oldImage = $product->image;
        $path = $request->file('image')->store('products', 'public');
        $product->update(['image' => $path]);

        if ($oldImage) {
            Storage::disk('public')->delete($oldImage);
        }

        $product->load('category');

        return ApiResponse::success(new ProductResource($product), 'Product image uploaded');
}
}
