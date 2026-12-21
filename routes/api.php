
<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\StockTransactionController;
use Illuminate\Support\Facades\Route;

// public authentication
Route::post('/login', [AuthController::class, 'login']);

// protected routes
Route::middleware('auth:sanctum')->group(function () {

    // authentication
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // admin and staff
    Route::middleware('role:admin,staff')->group(function () {

        // product routes - view
        Route::get('/products/low-stock', [ProductController::class, 'lowStock']);
        Route::get('/products', [ProductController::class, 'index']);
        Route::get('/products/{product}', [ProductController::class, 'show']);

        // category routes - view
        Route::get('/categories', [CategoryController::class, 'index']);
        Route::get('/categories/{category}', [CategoryController::class, 'show']);

        // stock transaction routes
        Route::get('/stock-transactions', [StockTransactionController::class, 'index']);
        Route::get('/stock-transactions/{stockTransaction}', [StockTransactionController::class, 'show']);

        // stock IN and OUT
        Route::post('/stock-transactions', [StockTransactionController::class, 'store']);

        // reports (daily, monthly, yearly)
        Route::get('/reports/stock', [ReportController::class, 'stock']);
    });

    // admin only
    Route::middleware('role:admin')->group(function () {

        // product management
        Route::post('/products', [ProductController::class, 'store']);
        Route::put('/products/{product}', [ProductController::class, 'update']);
        Route::delete('/products/{product}', [ProductController::class, 'destroy']);

        // category management
        Route::post('/categories', [CategoryController::class, 'store']);
        Route::put('/categories/{category}', [CategoryController::class, 'update']);
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);
    });
});
