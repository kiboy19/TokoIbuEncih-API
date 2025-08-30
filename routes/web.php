<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\InvoiceController;

Route::get('/', function () {
    return view('welcome');
});

// Auth
Route::post('/register', [AuthController::class, 'register']); // optional
Route::post('/login', [AuthController::class, 'login']);
Route::get('/_health', function () {
    return response()->json(['ok' => true, 'ts' => now()->toDateTimeString()]);
});

Route::middleware('auth:sanctum')->group(function() {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Products
    Route::get('/products', [ProductController::class, 'index']);
    Route::post('/products', [ProductController::class, 'store']);
    Route::get('/products/{product}', [ProductController::class, 'show']);
    Route::put('/products/{product}', [ProductController::class, 'update']);
    Route::delete('/products/{product}', [ProductController::class, 'destroy']);

    // Sales & Metrics
    Route::post('/sales', [SaleController::class, 'store']);
    Route::get('/sales/{sale}', [SaleController::class, 'show']);
    Route::get('/metrics', [SaleController::class, 'metrics']);

    // Invoice PDF
    Route::get('/sales/{sale}/invoice.pdf', [InvoiceController::class, 'download']);
});
