<?php

use App\Http\Controllers\Api\V1\AddressController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CustomerController;
use App\Http\Controllers\Api\V1\CustomerImageController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\EmployeeController;
use App\Http\Controllers\Api\V1\ProductCategoryController;
use App\Http\Controllers\Api\V1\ProductCategoryImageController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\ProductImageController;
use App\Http\Controllers\Api\V1\TransactionController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public: Auth
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    // Public: Baca katalog (etalse bisa dilihat sebelum login)
    Route::get('product-categories/options', [ProductCategoryController::class, 'options']);
    Route::apiResource('product-categories', ProductCategoryController::class)->only(['index', 'show']);
    Route::get('products/options', [ProductController::class, 'options']);
    Route::apiResource('products', ProductController::class)->only(['index', 'show']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);

        // Semua role yang sudah login
        Route::apiResource('transactions', TransactionController::class)->only(['index', 'show']);

        // Admin dan pekerja
        Route::middleware('role:admin,pekerja')->group(function () {
            Route::patch('products/{id}/stock', [ProductController::class, 'updateStock']);
            Route::patch('transactions/{id}/status', [TransactionController::class, 'updateStatus']);
            Route::post('transactions/{id}/return-decision', [TransactionController::class, 'decideReturn']);
        });

        // Khusus admin
        Route::middleware('role:admin')->group(function () {
            Route::post('product-categories/{id}/image', [ProductCategoryImageController::class, 'store']);
            Route::apiResource('product-categories', ProductCategoryController::class)->only(['store', 'update', 'destroy']);
            Route::post('products/{id}/image', [ProductImageController::class, 'store']);
            Route::apiResource('products', ProductController::class)->only(['store', 'update', 'destroy']);

            Route::get('customers/options', [CustomerController::class, 'options']);
            Route::post('customers/{id}/image', [CustomerImageController::class, 'store']);
            Route::apiResource('customers', CustomerController::class);
            Route::apiResource('employees', EmployeeController::class);
            Route::get('dashboard', [DashboardController::class, 'index']);
            Route::post('products/{id}/images', [ProductImageController::class, 'storeMany']);
            Route::patch('products/{id}/images/{imageId}/primary', [ProductImageController::class, 'setPrimary']);
            Route::delete('products/{id}/images/{imageId}', [ProductImageController::class, 'destroy']);
        });

        // Khusus customer
        Route::middleware('role:customer')->group(function () {
            Route::apiResource('addresses', AddressController::class);
            Route::get('checkout-options', fn () => \App\Helpers\ApiResponse::success(config('shop'), 'Checkout options'));

            Route::post('transactions', [TransactionController::class, 'store']);
            Route::post('transactions/{id}/pay', [TransactionController::class, 'pay']);
            Route::post('transactions/{id}/cancel', [TransactionController::class, 'cancel']);
            Route::post('transactions/{id}/complete', [TransactionController::class, 'complete']);
            Route::post('transactions/{id}/return', [TransactionController::class, 'requestReturn']);
        });
    });
});
