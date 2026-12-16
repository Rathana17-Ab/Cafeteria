<?php

use App\Http\Controllers\Api\V1\AnnouncementController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\CounterController;
use App\Http\Controllers\Api\V1\FavoriteController;
use App\Http\Controllers\Api\V1\MenuController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\ReviewController;
use App\Http\Controllers\Api\V1\StaffController;
use App\Http\Controllers\Api\V1\WalletController;
use App\Support\ApiPayload;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // ─── Health & Discovery ───────────────────────────────────────────────────
    Route::get('/ping', fn () => response()->json([
        'status' => 'ok',
        'app' => 'CampusBite Cafeteria API',
        'version' => 'v1',
        'currency' => 'USD',
        'khr_rate' => ApiPayload::KHR_RATE,
        'server_time' => now()->toIso8601String(),
    ]));

    // ─── Public Storefront & Auth Routes ──────────────────────────────────────
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/counters', [CounterController::class, 'index']);
    Route::get('/announcements', [AnnouncementController::class, 'index']);
    Route::get('/menu', [MenuController::class, 'index']);
    Route::get('/menu/{menuItem}', [MenuController::class, 'show']);

    // ─── Protected Student & Staff Routes (Sanctum Bearer Token) ──────────────
    Route::middleware('auth:sanctum')->group(function () {
        // Auth & Profile
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::match(['patch', 'post'], '/me', [AuthController::class, 'updateProfile']);
        Route::post('/me/avatar', [AuthController::class, 'updateAvatar']);

        // Favorites & Dish Ratings
        Route::get('/favorites', [FavoriteController::class, 'index']);
        Route::post('/menu/{menuItem}/favorite', [FavoriteController::class, 'toggle']);
        Route::post('/menu/{menuItem}/reviews', [ReviewController::class, 'store']);

        // Orders & Live Tracking
        Route::get('/orders', [OrderController::class, 'index']);
        Route::post('/orders', [OrderController::class, 'store']);
        Route::get('/orders/{id}', [OrderController::class, 'show'])->whereNumber('id');
        Route::post('/orders/{id}/cancel', [OrderController::class, 'cancel'])->whereNumber('id');

        // Bakong KHQR Payment Status, Sandbox Confirmation & Cancellation
        Route::get('/payments/{payment}/status', [PaymentController::class, 'status']);
        Route::post('/payments/{payment}/simulate', [PaymentController::class, 'simulate']);
        Route::post('/payments/{payment}/cancel', [PaymentController::class, 'cancel']);

        // Wallet
        Route::get('/wallet/balance', [WalletController::class, 'balance']);
        Route::post('/wallet/topup', [WalletController::class, 'topup']);
        Route::get('/wallet/transactions', [WalletController::class, 'transactions']);

        // Notifications Inbox
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead']);
        Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy']);

        // Staff / Counter Operations
        Route::prefix('staff')->group(function () {
            Route::get('/orders', [StaffController::class, 'orders']);
            Route::post('/orders/{order}/status', [StaffController::class, 'updateOrderStatus']);
            Route::post('/orders/{order}/confirm-cash', [StaffController::class, 'confirmCash']);
            Route::get('/menu', [StaffController::class, 'menu']);
            Route::post('/menu', [StaffController::class, 'storeMenuItem']);
            Route::match(['patch', 'post'], '/menu/{menuItem}', [StaffController::class, 'updateMenuItem']);
            Route::delete('/menu/{menuItem}', [StaffController::class, 'destroyMenuItem']);
        });
    });
});
