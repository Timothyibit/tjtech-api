<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\Auth\GithubAuthController;
use App\Http\Controllers\UploadController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\Admin\CustomerController;
use App\Http\Controllers\Api\V1\Admin\ArticleController;
use App\Http\Controllers\Api\V1\Admin\FaqController;
use App\Http\Controllers\Api\V1\FileStorageController;
use App\Http\Controllers\Api\V1\PublicContentController;
use App\Http\Controllers\Api\V1\Admin\ProductController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\Admin\OrderController as AdminOrderController;

Route::get('/test', function () {
    return response()->json([
        'status' => 'success',
        'message' => 'The API routing is fully operational.',
        'php_version' => phpversion(),
    ]);
});

// ==========================================
// AUTHENTICATION ROUTES
// ==========================================
Route::post('/register', [RegisteredUserController::class, 'store']);
Route::post('/login', [AuthenticatedSessionController::class, 'store']);
Route::get('/auth/github', [GithubAuthController::class, 'redirect']);
Route::get('/auth/github/callback', [GithubAuthController::class, 'callback']);

// ==========================================
// PUBLIC CONTENT ROUTES (No Token Required)
// ==========================================
Route::prefix('v1')->group(function () {
    Route::get('/articles', [PublicContentController::class, 'articles']);
    Route::get('/articles/{slug}', [PublicContentController::class, 'article']);
    Route::get('/faqs', [PublicContentController::class, 'faqs']);
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{slug}', [ProductController::class, 'show']);
    
    Route::post('/payment/verify', [OrderController::class, 'verify']);
});

// ==========================================
// PROTECTED ROUTES (Requires valid Token)
// ==========================================
Route::middleware(['auth:sanctum'])->group(function () {
    
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy']);
    
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // V1 API Endpoints
    Route::prefix('v1')->group(function () {
        
        // Customer Dashboard & Analytics
        Route::get('/dashboard/stats', [DashboardController::class, 'stats']);
        Route::get('/dashboard/chart', [DashboardController::class, 'chart']);
        Route::get('/dashboard/sales', [DashboardController::class, 'sales']);

        // User Profile & Security Settings
        Route::get('/user', [UserController::class, 'show']);
        Route::put('/user/profile', [UserController::class, 'updateProfile']);
        Route::put('/user/password', [UserController::class, 'updatePassword']);

        // E-Commerce & Checkout
        Route::get('/orders', [OrderController::class, 'index']);
        Route::post('/checkout', [OrderController::class, 'checkout']);

        // Cloudflare R2 Secure File Storage
        Route::post('/storage/avatar', [FileStorageController::class, 'uploadAvatar']);
        Route::post('/storage/secure-link', [FileStorageController::class, 'generateSecureLink']);
        Route::post('/storage/article-image', [FileStorageController::class, 'uploadArticleImage']);
        Route::post('/storage/product-asset', [FileStorageController::class, 'uploadProductAsset']);

        // ==========================================
        // ADMIN MANAGEMENT ROUTES (Protected by RBAC)
        // ==========================================
        Route::prefix('admin')->middleware(['role:admin'])->group(function () {
            Route::get('/customers', [CustomerController::class, 'index']);
            
            Route::get('/orders', [AdminOrderController::class, 'index']);
            Route::get('/orders/stats', [AdminOrderController::class, 'stats']);
            Route::get('/orders/{id}', [AdminOrderController::class, 'show']);
            Route::put('/orders/{id}/status', [AdminOrderController::class, 'updateStatus']);

            Route::apiResource('articles', ArticleController::class);
            Route::apiResource('faqs', FaqController::class);
            Route::apiResource('products', ProductController::class);
        });
    });
    
});

// ==========================================
// AI CHAT ROUTES
// ==========================================
Route::post('/chats', [ChatController::class, 'store']);
Route::get('/chats/{id}', [ChatController::class, 'show']);
Route::post('/chats/{id}', [ChatController::class, 'stream']);

Route::post('/chats/{id}/votes', [ChatController::class, 'storeVote']);
Route::delete('/chats/{id}/messages', [ChatController::class, 'deleteMessage']);
Route::get('/chats', [ChatController::class, 'index']);
Route::delete('/chats/{id}', [ChatController::class, 'destroy']);
Route::patch('/chats/{id}/title', [ChatController::class, 'updateTitle']);
Route::patch('/chats/{id}/visibility', [ChatController::class, 'updateVisibility']);
Route::get('/chats/{id}/votes', [ChatController::class, 'getVotes']);

// ==========================================
// FILE UPLOAD ROUTES
// ==========================================
Route::post('/upload/{chatId}', [UploadController::class, 'store']);
Route::delete('/upload', [UploadController::class, 'destroy']);