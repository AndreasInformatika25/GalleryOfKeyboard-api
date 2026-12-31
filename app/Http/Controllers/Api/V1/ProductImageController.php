<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\UploadProductImageRequest;
use App\Http\Requests\UploadProductImagesRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class ProductImageController extends Controller
{
    public const MAX_IMAGES = 6;

    // Endpoint lama (single upload): tetap sinkron dengan galeri & kolom mirror
    public function store(UploadProductImageRequest $request, string $id)
    {
        $product = Product::find($id);

        if (!$product) {
            return ApiResponse::error(message: 'Product not found', status: Response::HTTP_NOT_FOUND);
        }

        $oldPath = null;
        $newPath = $request->file('image')->store('products', 'public');

        try {
            DB::transaction(function () use ($product, $newPath, &$oldPath) {
                $primary = $product->images()->where('is_primary', true)->first()
                    ?? $product->images()->first();

                if ($primary) {
                    $oldPath = $primary->image_path;
                    $primary->update([
                        'image_path' => $newPath,
                        'is_primary' => true,
                    ]);
                } else {
                    $product->images()->create([
                        'image_path' => $newPath,
                        'sort_order' => 0,
                        'is_primary' => true,
                    ]);
                }

                $product->syncPrimaryImage();
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($newPath);
            throw $e;
        }

        if ($oldPath && $oldPath !== $newPath) {
            Storage::disk('public')->delete($oldPath);
        }

        return ApiResponse::success(
            new ProductResource($product->fresh(['category', 'images'])),
            'Product image uploaded'
        );
    }

    // Upload banyak foto sekaligus ke galeri produk
    public function storeMany(UploadProductImagesRequest $request, string $id)
    {
        $product = Product::find($id);

        if (!$product) {
            return ApiResponse::error(message: 'Product not found', status: Response::HTTP_NOT_FOUND);
        }

        $files = $request->file('images', []);
        $currentCount = $product->images()->count();
        $remaining = self::MAX_IMAGES - $currentCount;

        if (count($files) > $remaining) {
            throw ValidationException::withMessages([
                'images' => $remaining > 0
                    ? "Total foto produk maksimal " . self::MAX_IMAGES . " (tersisa {$remaining} slot lagi)."
                    : "Galeri produk sudah penuh (maksimal " . self::MAX_IMAGES . " foto).",
            ]);
        }

        $storedPaths = [];

        try {
            DB::transaction(function () use ($product, $files, &$storedPaths) {
                $nextOrder = ($product->images()->max('sort_order') ?? -1) + 1;
                $hasPrimary = $product->images()->where('is_primary', true)->exists();

                foreach ($files as $index => $file) {
                    $path = $file->store('products', 'public');
                    $storedPaths[] = $path;

                    $product->images()->create([
                        'image_path' => $path,
                        'sort_order' => $nextOrder + $index,
                        'is_primary' => !$hasPrimary && $index === 0,
                    ]);
                }

                $product->syncPrimaryImage();
            });
        } catch (\Throwable $e) {
            foreach ($storedPaths as $path) {
                Storage::disk('public')->delete($path);
            }
            throw $e;
        }

        return ApiResponse::success(
            new ProductResource($product->fresh(['category', 'images'])),
            'Product images uploaded',
            Response::HTTP_CREATED
        );
    }

    public function setPrimary(string $id, string $imageId)
    {
        $product = Product::find($id);

        if (!$product) {
            return ApiResponse::error(message: 'Product not found', status: Response::HTTP_NOT_FOUND);
        }

        $image = $product->images()->find($imageId);

        if (!$image) {
            return ApiResponse::error(message: 'Product image not found', status: Response::HTTP_NOT_FOUND);
        }

        DB::transaction(function () use ($product, $image) {
            $product->images()->whereKeyNot($image->id)->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
            $product->update(['image' => $image->image_path]);
        });

        return ApiResponse::success(
            new ProductResource($product->fresh(['category', 'images'])),
            'Primary product image updated'
        );
    }

    public function destroy(string $id, string $imageId)
    {
        $product = Product::find($id);

        if (!$product) {
            return ApiResponse::error(message: 'Product not found', status: Response::HTTP_NOT_FOUND);
        }

        $image = $product->images()->find($imageId);

        if (!$image) {
            return ApiResponse::error(message: 'Product image not found', status: Response::HTTP_NOT_FOUND);
        }

        $path = $image->image_path;

        DB::transaction(function () use ($product, $image) {
            $image->delete();
            $product->syncPrimaryImage();
        });

        Storage::disk('public')->delete($path);

        return ApiResponse::success(
            new ProductResource($product->fresh(['category', 'images'])),
            'Product image deleted'
        );
    }
}
