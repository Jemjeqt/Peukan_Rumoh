<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\UnduhAplikasiController;

// Pedagang Controllers
use App\Http\Controllers\Pedagang\DashboardController as PedagangDashboardController;
use App\Http\Controllers\Pedagang\ProductController as PedagangProductController;
use App\Http\Controllers\Pedagang\OrderController as PedagangOrderController;
use App\Http\Controllers\Pedagang\ReturnController as PedagangReturnController;
use App\Http\Controllers\Pedagang\ReviewController as PedagangReviewController;
use App\Http\Controllers\Pedagang\TransactionController as PedagangTransactionController;

// Kurir Controllers
use App\Http\Controllers\Kurir\DashboardController as KurirDashboardController;
use App\Http\Controllers\Kurir\DeliveryController as KurirDeliveryController;
use App\Http\Controllers\Kurir\ReturnController as KurirReturnController;

// Pembeli Controllers
use App\Http\Controllers\Pembeli\ShopController;
use App\Http\Controllers\Pembeli\CartController;
use App\Http\Controllers\Pembeli\CheckoutController;
use App\Http\Controllers\Pembeli\OrderHistoryController as PembeliOrderController;

// Chat
use App\Http\Controllers\ChatController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Public routes
Route::get('/', [HomeController::class, 'welcome'])->name('welcome');
Route::get('/unduh-aplikasi', UnduhAplikasiController::class)->name('apk.unduh');

// Guest routes (login, register, forgot password)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');

    // Forgot Password
    Route::get('/forgot-password', [ForgotPasswordController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [ForgotPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [ForgotPasswordController::class, 'resetPassword'])->name('password.update');
});

// Authenticated user routes
Route::middleware('auth')->group(function () {
    Route::get('/home', [HomeController::class, 'index'])->name('home');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Verifikasi email
    Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [VerificationController::class, 'send'])
        ->middleware('throttle:6,1')->name('verification.send');

    // Chat routes (static segments first to avoid route conflicts)
    Route::get('/chat/unread', [ChatController::class, 'unreadCount'])->name('chat.unread');
    Route::get('/chat', [ChatController::class, 'inbox'])->name('chat.index');
    Route::get('/chat/{user}/messages', [ChatController::class, 'getMessages'])->name('chat.messages');
    Route::get('/chat/{user}', [ChatController::class, 'show'])->name('chat.show');
    Route::post('/chat/{user}', [ChatController::class, 'send'])->name('chat.send');

    // Shop routes (for pembeli)
    Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
    Route::get('/shop/{product}', [ShopController::class, 'show'])->name('shop.show');

    // Cart routes
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/add/{product}', [CartController::class, 'add'])->name('cart.add');
    Route::post('/cart/{cart}/update', [CartController::class, 'update'])->name('cart.update');
    Route::post('/cart/{cart}/remove', [CartController::class, 'remove'])->name('cart.remove');
    Route::post('/cart/clear', [CartController::class, 'clear'])->name('cart.clear');

    // Checkout routes
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'process'])->name('checkout.process');
    Route::get('/checkout/payment', [CheckoutController::class, 'payment'])->name('checkout.payment');
    Route::get('/checkout/success/{order}', [CheckoutController::class, 'success'])->name('checkout.success');
    Route::get('/checkout/pay/{order}', [CheckoutController::class, 'payOrder'])->name('checkout.pay-order');

    // Notifikasi pedagang dan kurir
    Route::prefix('notifications')->name('notifications.')->controller(NotificationController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/unread', 'unread')->name('unread');
        Route::post('/read-all', 'readAll')->name('read-all');
        Route::get('/{notification}', 'open')->name('open');
    });

    // Profile routes
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::post('/profile/update', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Pembeli Order History routes
    Route::prefix('orders')->name('pembeli.orders.')->group(function () {
        Route::get('/', [PembeliOrderController::class, 'index'])->name('index');
        Route::get('/{order}', [PembeliOrderController::class, 'show'])->name('show');
        Route::post('/{order}/review', [PembeliOrderController::class, 'storeReview'])->name('review');
        Route::get('/{order}/return', [PembeliOrderController::class, 'createReturn'])->name('return');
        Route::post('/{order}/return', [PembeliOrderController::class, 'storeReturn'])->name('return.store');
        Route::post('/{order}/confirm-replacement', [PembeliOrderController::class, 'confirmReplacement'])->name('confirm-replacement');
        Route::post('/{order}/confirm-refund', [PembeliOrderController::class, 'confirmRefund'])->name('confirm-refund');
        Route::post('/{order}/confirm-delivery', [PembeliOrderController::class, 'confirmDelivery'])->name('confirm-delivery');
    });
});

// Pedagang routes
Route::middleware(['auth', 'pedagang', 'approved'])->prefix('pedagang')->name('pedagang.')->group(function () {
    Route::get('/dashboard', [PedagangDashboardController::class, 'index'])->name('dashboard');

    // Product management
    Route::resource('products', PedagangProductController::class);

    // Order management
    Route::get('/orders', [PedagangOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [PedagangOrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/process', [PedagangOrderController::class, 'process'])->name('orders.process');
    Route::post('/orders/{order}/ready-pickup', [PedagangOrderController::class, 'readyPickup'])->name('orders.ready-pickup');

    // Return management
    Route::get('/returns', [PedagangReturnController::class, 'index'])->name('returns.index');
    Route::get('/returns/{return}', [PedagangReturnController::class, 'show'])->name('returns.show');
    Route::post('/returns/{return}/approve', [PedagangReturnController::class, 'approve'])->name('returns.approve');
    Route::post('/returns/{return}/reject', [PedagangReturnController::class, 'reject'])->name('returns.reject');
    Route::post('/returns/{return}/send-replacement', [PedagangReturnController::class, 'sendReplacement'])->name('returns.send-replacement');
    Route::post('/returns/{return}/send-refund', [PedagangReturnController::class, 'sendRefund'])->name('returns.send-refund');

    // Reviews
    Route::get('/reviews', [PedagangReviewController::class, 'index'])->name('reviews.index');
    Route::post('/reviews/{review}/reply', [PedagangReviewController::class, 'reply'])->name('reviews.reply');

    // Riwayat transaksi
    Route::get('/transactions', [PedagangTransactionController::class, 'index'])->name('transactions.index');

    // Report Export
    Route::get('/report/export', [PedagangDashboardController::class, 'exportReport'])->name('report.export');
});

// Kurir routes
Route::middleware(['auth', 'kurir', 'approved'])->prefix('kurir')->name('kurir.')->group(function () {
    Route::get('/dashboard', [KurirDashboardController::class, 'index'])->name('dashboard');

    // Delivery management
    Route::get('/deliveries', [KurirDeliveryController::class, 'index'])->name('deliveries.index');
    Route::get('/deliveries/history', [KurirDeliveryController::class, 'history'])->name('deliveries.history');
    Route::get('/deliveries/{order}', [KurirDeliveryController::class, 'show'])->name('deliveries.show');
    Route::post('/deliveries/{order}/pickup', [KurirDeliveryController::class, 'pickup'])->name('deliveries.pickup');
    Route::post('/deliveries/{order}/deliver', [KurirDeliveryController::class, 'deliver'])->name('deliveries.deliver');

    // Return management
    Route::get('/returns', [KurirReturnController::class, 'index'])->name('returns.index');
    Route::get('/returns/{return}', [KurirReturnController::class, 'show'])->name('returns.show');
    Route::post('/returns/{return}/pickup', [KurirReturnController::class, 'pickup'])->name('returns.pickup');
    Route::post('/returns/{return}/deliver', [KurirReturnController::class, 'deliver'])->name('returns.deliver');
    Route::post('/returns/{return}/deliver-replacement', [KurirReturnController::class, 'deliverReplacement'])->name('returns.deliver-replacement');
});

// Simulate payment result
Route::get('/checkout/demo-pay/{order}/{result}', [CheckoutController::class, 'simulatePayment'])
    ->name('checkout.demo-pay')
    ->middleware('auth');
