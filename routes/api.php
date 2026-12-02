<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\UploadController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\Admin\ArticleController;
use App\Http\Controllers\Api\V1\Admin\FaqController;
use App\Http\Controllers\Api\V1\FileStorageController;
use App\Http\Controllers\Api\V1\PublicContentController;
use App\Http\Controllers\Api\V1\Admin\ProductController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\ReviewController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Api\V1\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\GithubAuthController;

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

// Socialite OAuth Redirect & Callback
Route::get('/auth/google', [GoogleAuthController::class, 'redirect']);
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback']);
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

// Helper function to return user with eager-loaded roles
$resolveUser = function (Request $request) {
    $user = $request->user();
    if ($user) {
        $user->load('roles');
    }
    return response()->json($user);
};

// ==========================================
// PROTECTED ROUTES (Requires valid Sanctum Token)
// ==========================================
Route::middleware(['auth:sanctum'])->group(function () use ($resolveUser) {
    
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy']);
    
    // Core Profile Routes (supports both /api/user and /api/v1/user)
    Route::get('/user', $resolveUser);

    // V1 API Endpoints
    Route::prefix('v1')->group(function () use ($resolveUser) {
        
        Route::get('/user', $resolveUser);
        Route::put('/user/profile', [UserController::class, 'updateProfile']);
        Route::post('/user/avatar', [UserController::class, 'uploadAvatar']);
        Route::put('/user/password', [UserController::class, 'updatePassword']);
        Route::delete('/user', [UserController::class, 'destroy']);

        // Customer Dashboard & Analytics
        Route::get('/dashboard/stats', [DashboardController::class, 'stats']);
        Route::get('/dashboard/chart', [DashboardController::class, 'chart']);
        Route::get('/dashboard/sales', [DashboardController::class, 'sales']);

        // E-Commerce & Checkout
        Route::get('/orders', [OrderController::class, 'index']);
        Route::post('/checkout', [OrderController::class, 'checkout']);
        Route::post('/products/{productId}/reviews', [ReviewController::class, 'store']);
        Route::put('/products/{productId}/reviews/{reviewId}', [ReviewController::class, 'update']);
        Route::delete('/products/{productId}/reviews/{reviewId}', [ReviewController::class, 'destroy']);
        
        // Secure Cloudflare R2 Expiring Download Generation
        Route::get('/downloads/{productId}', [FileStorageController::class, 'generateExpiringDownloadUrl']);
        Route::post('/storage/secure-link', [FileStorageController::class, 'generateSecureLink']);
        Route::post('/storage/article-image', [FileStorageController::class, 'uploadArticleImage']);
        Route::post('/storage/product-asset', [FileStorageController::class, 'uploadProductAsset']);

        // System Asset Storage (Multi-Disk R2 / S3)
        Route::post('/assets/upload', [UploadController::class, 'store']);
        Route::delete('/assets/delete', [UploadController::class, 'destroy']);

        // ==========================================
        // SYSTEM ADMINISTRATOR RESTRICTED ROUTES
        // ==========================================
        Route::prefix('admin')->middleware(['role:admin'])->group(function () {
            
            Route::get('/customers', [AdminCustomerController::class, 'index']);
            Route::get('/customers/{id}', [AdminCustomerController::class, 'show']);
            Route::get('/customers/{id}/payments', [AdminCustomerController::class, 'payments']);
            Route::put('/customers/{id}/role', [AdminCustomerController::class, 'updateRole']);
            Route::put('/customers/{id}/status', [AdminCustomerController::class, 'updateStatus']);
            Route::delete('/customers/{id}', [AdminCustomerController::class, 'destroy']);
            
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

// Chat AI agent routes
Route::post('/chat', [ChatController::class, 'store']);
Route::get('/chat/{id}', [ChatController::class, 'show']);
