<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public routes
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/login', [AuthController::class, 'login']);

// Public product routes
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{product}', [ProductController::class, 'show']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // User profile management (for Flutter)
    Route::put('/user/profile', [AuthController::class, 'updateProfile']);
    Route::post('/user/avatar', [AuthController::class, 'uploadAvatar']);
    Route::put('/user/password', [AuthController::class, 'changePassword']);

    // Pedagang product management
    Route::middleware('approved')->group(function () {
        Route::post('/products', [ProductController::class, 'store']);
        Route::put('/products/{product}', [ProductController::class, 'update']);
        Route::delete('/products/{product}', [ProductController::class, 'destroy']);
        Route::post('/products/{product}/image', [ProductController::class, 'uploadImage']);
    });

    // Buyer cart management
    Route::prefix('cart')->controller(App\Http\Controllers\Api\CartController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::put('/{cart}', 'update');
        Route::delete('/{cart}', 'destroy');
        Route::delete('/', 'clear');
    });

    // Buyer order management
    Route::prefix('orders')->controller(App\Http\Controllers\Api\OrderController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('/{order}', 'show');
        Route::post('/{order}/payment', 'confirmPayment');
        Route::post('/{order}/confirm-delivery', 'confirmDelivery');
        Route::post('/{order}/review', 'storeReview');
        Route::post('/{order}/return', 'storeReturn');
        Route::post('/{order}/confirm-replacement', 'confirmReplacement');
        Route::post('/{order}/confirm-refund', 'confirmRefund');
    });
});
