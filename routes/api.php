<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductPhotoController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WishlistController;
use Illuminate\Support\Facades\Route;

Route::apiResource('users', UserController::class);
Route::apiResource('categories', CategoryController::class);
Route::apiResource('products', ProductController::class);
Route::patch('products/{product}/moderate', [ProductController::class, 'moderate'])->name('products.moderate');

Route::apiResource('wishlists', WishlistController::class)->only(['index', 'store', 'show', 'destroy']);
Route::apiResource('orders', OrderController::class);
Route::apiResource('payments', PaymentController::class);
Route::apiResource('product-photos', ProductPhotoController::class);
Route::apiResource('reviews', ReviewController::class);
Route::apiResource('conversations', ConversationController::class)->only(['index', 'store', 'show', 'destroy']);
Route::apiResource('messages', MessageController::class)->only(['index', 'store', 'show', 'destroy']);
