<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\Pedagang\DashboardController as PedagangDashboardController;
use App\Http\Controllers\Api\Pedagang\ProductController as PedagangProductController;
use App\Http\Controllers\Api\Pedagang\OrderController as PedagangOrderController;
use App\Http\Controllers\Api\Pedagang\ReportController as PedagangReportController;
use App\Http\Controllers\Api\Pedagang\ReturnController as PedagangReturnController;
use App\Http\Controllers\Api\Pedagang\ChatController as PedagangChatController;
use App\Http\Controllers\Api\Pedagang\NotificationController as PedagangNotificationController;
use App\Http\Controllers\Api\Pedagang\ProfileController as PedagangProfileController;
use App\Http\Controllers\Api\Pedagang\ReviewController as PedagangReviewController;
use App\Http\Controllers\Api\Pedagang\TransactionController as PedagangTransactionController;
use App\Http\Controllers\Api\Kurir\DashboardController as KurirDashboardController;
use App\Http\Controllers\Api\Kurir\DeliveryController as KurirDeliveryController;
use App\Http\Controllers\Api\Kurir\ReturnController as KurirReturnController;
use App\Http\Controllers\Api\Kurir\ChatController as KurirChatController;
use App\Http\Controllers\Api\Kurir\NotificationController as KurirNotificationController;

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

    // Pedagang: profil toko tetap bisa diakses sebelum akun aktif
    Route::middleware('pedagang')->prefix('pedagang')->group(function () {
        Route::get('/profile', [PedagangProfileController::class, 'show']);
        Route::post('/profile', [PedagangProfileController::class, 'update']);
    });

    // Pedagang: dashboard dan data produk milik sendiri
    Route::middleware(['pedagang', 'approved'])->prefix('pedagang')->group(function () {
        Route::get('/dashboard', [PedagangDashboardController::class, 'index']);
        Route::get('/products', [PedagangProductController::class, 'index']);
        Route::get('/products/{product}', [PedagangProductController::class, 'show']);
        Route::get('/categories', [PedagangProductController::class, 'categories']);
        Route::get('/used-categories', [PedagangProductController::class, 'usedCategories']);

        Route::get('/orders', [PedagangOrderController::class, 'index']);
        Route::get('/orders/{order}', [PedagangOrderController::class, 'show']);
        Route::post('/orders/{order}/process', [PedagangOrderController::class, 'process']);
        Route::post('/orders/{order}/ready-pickup', [PedagangOrderController::class, 'readyPickup']);

        Route::get('/returns', [PedagangReturnController::class, 'index']);
        Route::get('/returns/{return}', [PedagangReturnController::class, 'show']);
        Route::post('/returns/{return}/approve', [PedagangReturnController::class, 'approve']);
        Route::post('/returns/{return}/reject', [PedagangReturnController::class, 'reject']);
        Route::post('/returns/{return}/send-replacement', [PedagangReturnController::class, 'sendReplacement']);
        Route::post('/returns/{return}/send-refund', [PedagangReturnController::class, 'sendRefund']);

        Route::get('/reviews', [PedagangReviewController::class, 'index']);
        Route::post('/reviews/{review}/reply', [PedagangReviewController::class, 'reply']);

        Route::get('/transactions', [PedagangTransactionController::class, 'index']);
        Route::get('/report/export', [PedagangReportController::class, 'export']);

        Route::get('/chats', [PedagangChatController::class, 'index']);
        Route::get('/chats/{user}', [PedagangChatController::class, 'show']);
        Route::post('/chats/{user}', [PedagangChatController::class, 'store']);

        Route::get('/notifications', [PedagangNotificationController::class, 'index']);
        Route::post('/notifications/read-all', [PedagangNotificationController::class, 'readAll']);
        Route::post('/notifications/{notification}/read', [PedagangNotificationController::class, 'read']);
    });

    // Pedagang product management
    Route::middleware('approved')->group(function () {
        Route::post('/products', [ProductController::class, 'store']);
        Route::put('/products/{product}', [ProductController::class, 'update']);
        Route::delete('/products/{product}', [ProductController::class, 'destroy']);
        Route::post('/products/{product}/image', [ProductController::class, 'uploadImage']);
    });

// Kurir: dashboard dan pengiriman
Route::middleware(['kurir', 'approved'])
    ->prefix('kurir')
    ->group(function () {
        // Dashboard
        Route::get('/dashboard', [KurirDashboardController::class, 'index']);

        // Daftar dan riwayat pengiriman
        Route::get('/deliveries', [KurirDeliveryController::class, 'index']);
        Route::get('/deliveries/history', [KurirDeliveryController::class, 'history']);

        // Detail pengiriman
        Route::get('/deliveries/{order}', [KurirDeliveryController::class, 'show']);

        // Aksi pengiriman
        Route::post('/deliveries/{order}/pickup', [KurirDeliveryController::class, 'pickup']);
        Route::post('/deliveries/{order}/deliver', [KurirDeliveryController::class, 'deliver']);

        // Return Kurir
        Route::get('/returns', [KurirReturnController::class, 'index']);
        Route::get('/returns/{return}', [KurirReturnController::class, 'show']);

        Route::post('/returns/{return}/pickup', [KurirReturnController::class, 'pickup']);
        Route::post('/returns/{return}/deliver', [KurirReturnController::class, 'deliver']);
        Route::post('/returns/{return}/deliver-replacement', [KurirReturnController::class, 'deliverReplacement']);

        Route::get('/chats', [KurirChatController::class, 'index']);
        Route::get('/chats/{user}', [KurirChatController::class, 'show']);
        Route::post('/chats/{user}', [KurirChatController::class, 'store']);

        Route::get('/notifications', [KurirNotificationController::class, 'index']);
        Route::post('/notifications/read-all', [KurirNotificationController::class, 'readAll']);
        Route::post('/notifications/{notification}/read', [KurirNotificationController::class, 'read']);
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
