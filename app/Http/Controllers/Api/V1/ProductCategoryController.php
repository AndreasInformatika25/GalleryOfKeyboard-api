<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetProductCategoriesRequest;
use App\Http\Requests\StoreProductCategoryRequest;
use App\Http\Requests\UpdateProductCategoryRequest;
use App\Http\Resources\ProductCategoryResource;
use Illuminate\Http\Request;
use App\Models\ProductCategory;
use App\Http\Resources\PaginatedResource;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Storage;

class ProductCategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(GetProductCategoriesRequest $request)
    {
        $categories = ProductCategory::search($request->search)
        ->orderBy($request->sort_by ?? 'created_at', $request->sort_order ?? 'desc')
        ->paginate($request->limit ?? 10);

        return ApiResponse::success(
            new PaginatedResource($categories, ProductCategoryResource::class),
            'Product categories list'
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreProductCategoryRequest $request)
    {
        $category = ProductCategory::create($request->validated());

        return ApiResponse::success(
            new ProductCategoryResource($category),
            'Product category created successfully',
            Response::HTTP_CREATED
        );
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $category = ProductCategory::find($id);

        if(!$category) {
            return ApiResponse::error(
                message: 'Product category not found',
                status: Response::HTTP_NOT_FOUND
            );
        }

        return ApiResponse::success(
            new ProductCategoryResource($category),
            'Product category details'
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProductCategoryRequest $request, string $id)
    {
        $category = ProductCategory::find($id);

        if(!$category) {
            return ApiResponse::error(
                message: 'Product category not found',
                status: Response::HTTP_NOT_FOUND
            );
        }

        $category->update($request->validated());

        return ApiResponse::success(
            new ProductCategoryResource($category),
            'Product category updated successfully'
        );
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $category = ProductCategory::find($id);

        if (!$category) {
            return ApiResponse::error(
                message: 'Product category not found',
                status: Response::HTTP_NOT_FOUND
            );
        }

        if ($category->products()->exists()) {
            return ApiResponse::error(
                message: 'Category cannot be deleted because it has products',
                status: Response::HTTP_CONFLICT
            );
        }

        $image = $category->image;
        $category->delete();

        if ($image) {
            Storage::disk('public')->delete($image);
        }

        return ApiResponse::success(null, 'Product category deleted successfully');
    }

    public function options(GetProductCategoriesRequest $request)
    {
        $categories = ProductCategory::select('id', 'name')
        ->search($request->search)
        ->orderBy('name')
        ->get();

        return ApiResponse::success(
            ProductCategoryResource::collection($categories),
            'Product categories list'
        );
    }
}
