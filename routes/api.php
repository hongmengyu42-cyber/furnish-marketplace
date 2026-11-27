<?php

use App\Http\Controllers\Api\HealthCheckController;
use App\Http\Controllers\Api\ProductApiController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthCheckController::class)->middleware('throttle:120,1')->name('api.health');

Route::middleware('throttle:api')->group(function () {
    Route::get('/categories', [ProductApiController::class, 'categories'])->name('api.categories.index');
    Route::get('/products', [ProductApiController::class, 'index'])->name('api.products.index');
    Route::get('/products/{product}', [ProductApiController::class, 'show'])->name('api.products.show');
});
