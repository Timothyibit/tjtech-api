<?php

use App\Http\Controllers\Api\V1\Admin\ArticleController;
use App\Http\Controllers\Api\V1\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Api\V1\Admin\FaqController;
use App\Http\Controllers\Api\V1\Admin\NotificationBroadcastController;
use App\Http\Controllers\Api\V1\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Api\V1\Admin\ProductController;
use App\Http\Controllers\Api\V1\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Api\V1\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\Api\V1\Admin\SupportController as AdminSupportController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\FileStorageController;
use App\Http\Controllers\Api\V1\MediaController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\PortfolioController;
use App\Http\Controllers\Api\V1\SiteContentController;
use App\Http\Controllers\Api\V1\PublicContentController;
use App\Http\Controllers\Api\V1\ReviewController;
use App\Http\Controllers\Api\V1\SupportController;
use App\Http\Controllers\Api\V1\TwoFactorController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\UserNotificationController;
use App\Http\Controllers\Api\V1\WishlistController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\GithubAuthController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\UploadController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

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
// PUBLIC CONTENT, MEDIA & SUPPORT DESK ROUTES
// ==========================================
Route::prefix('v1')->group(function () {
    Route::get('/articles', [PublicContentController::class, 'articles']);
    Route::get('/articles/{slug}', [PublicContentController::class, 'article']);
    Route::get('/faqs', [PublicContentController::class, 'faqs']);
    Route::get('/portfolio', [PortfolioController::class, 'index']);
    Route::get('/site', [SiteContentController::class, 'index']);
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{slug}', [ProductController::class, 'show']);
    Route::post('/products/{productId}/reviews/{reviewId}/helpful', [ReviewController::class, 'vote']);
    Route::post('/payment/verify', [OrderController::class, 'verify']);

    // Unified CORS-safe public media delivery + signed email verification callback
    Route::get('/media/{path}', [MediaController::class, 'show'])->where('path', '.*');
    Route::get('/user/email/verify/{token}', [UserController::class, 'confirmEmailChange']);

    // Unified Support Desk (supports Sanctum Bearer users & guest X-Support-Visitor sessions)
    Route::prefix('support')->group(function () {
        Route::get('/health', [SupportController::class, 'health']);
        Route::get('/conversations', [SupportController::class, 'index']);
        Route::post('/conversations', [SupportController::class, 'store']);
        Route::get('/conversations/{id}', [SupportController::class, 'show']);
        Route::patch('/conversations/{id}', [SupportController::class, 'update']);
        Route::delete('/conversations/{id}', [SupportController::class, 'destroy']);
        Route::post('/conversations/{id}/messages', [SupportController::class, 'storeMessage']);
        Route::delete('/conversations/{id}/messages', [SupportController::class, 'deleteMessages']);
        Route::post('/conversations/{id}/stream', [SupportController::class, 'stream']);
        Route::get('/conversations/{id}/votes', [SupportController::class, 'getVotes']);
        Route::post('/conversations/{id}/votes', [SupportController::class, 'storeVote']);
    });
});

$resolveUser = function (Request $request) {
    return app(UserController::class)->show($request);
};

// ==========================================
// AUTHENTICATED ROUTES (Allowed during 2FA pending challenge)
// ==========================================
Route::middleware(['auth:sanctum'])->group(function () use ($resolveUser) {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy']);
    Route::get('/user', $resolveUser);

    Route::prefix('v1')->group(function () use ($resolveUser) {
        Route::get('/user', $resolveUser);
        Route::get('/user/2fa/status', [TwoFactorController::class, 'status']);
        Route::post('/user/2fa/verify', [TwoFactorController::class, 'verify']);
        Route::post('/user/2fa/setup', [TwoFactorController::class, 'setup']);
        Route::post('/user/2fa/confirm', [TwoFactorController::class, 'confirm']);
    });
});

// ==========================================
// FULL-PRIVILEGE PROTECTED ROUTES (Requires valid Sanctum Token + 2FA Verified)
// ==========================================
Route::middleware(['auth:sanctum', '2fa.verified'])->prefix('v1')->group(function () {
    Route::put('/user/profile', [UserController::class, 'updateProfile']);
    Route::post('/user/avatar', [UserController::class, 'uploadAvatar']);
    Route::put('/user/password', [UserController::class, 'updatePassword']);
    Route::post('/user/email/change-request', [UserController::class, 'requestEmailChange']);
    Route::post('/user/email/change-confirm', [UserController::class, 'confirmEmailChange']);
    Route::delete('/user', [UserController::class, 'destroy']);

    Route::post('/user/2fa/recovery-codes', [TwoFactorController::class, 'regenerateRecoveryCodes']);
    Route::post('/user/2fa/disable', [TwoFactorController::class, 'disable']);

    Route::get('/user/notifications', [UserNotificationController::class, 'index']);
    Route::post('/user/notifications/read-all', [UserNotificationController::class, 'markAllRead']);
    Route::post('/user/notifications/{id}/read', [UserNotificationController::class, 'markRead']);

    Route::get('/user/wishlist', [WishlistController::class, 'index']);
    Route::post('/user/wishlist/{productId}', [WishlistController::class, 'toggle']);
    Route::delete('/user/wishlist/{productId}', [WishlistController::class, 'destroy']);

    Route::post('/support/conversations/claim', [SupportController::class, 'claim']);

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
    Route::post('/assets/upload/{chatId?}', [UploadController::class, 'store']);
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
        Route::post('/orders/{id}/cancel', [AdminOrderController::class, 'cancel']);
        Route::post('/orders/{id}/refund', [AdminOrderController::class, 'refund']);

        Route::get('/reviews', [AdminReviewController::class, 'index']);
        Route::post('/reviews/{id}/reply', [AdminReviewController::class, 'reply']);
        Route::delete('/reviews/{id}', [AdminReviewController::class, 'destroy']);

        Route::get('/support/overview', [AdminSupportController::class, 'overview']);
        Route::get('/support/notifications', [AdminSupportController::class, 'notifications']);
        Route::post('/support/conversations/{id}/reply', [AdminSupportController::class, 'reply']);
        Route::patch('/support/conversations/{id}/status', [AdminSupportController::class, 'updateStatus']);

        Route::get('/settings/security', [AdminSettingsController::class, 'getSecurity']);
        Route::put('/settings/security', [AdminSettingsController::class, 'updateSecurity']);
        Route::get('/settings/notifications', [AdminSettingsController::class, 'getNotifications']);
        Route::put('/settings/notifications', [AdminSettingsController::class, 'updateNotifications']);

        Route::get('/notifications/recipients', [NotificationBroadcastController::class, 'recipients']);
        Route::get('/notifications/broadcasts', [NotificationBroadcastController::class, 'index']);
        Route::post('/notifications/broadcast', [NotificationBroadcastController::class, 'store']);

        Route::apiResource('articles', ArticleController::class);
        Route::apiResource('faqs', FaqController::class);
        Route::get('/portfolio', [PortfolioController::class, 'adminIndex']);
        Route::put('/portfolio', [PortfolioController::class, 'updateAll']);
        Route::put('/portfolio/{section}', [PortfolioController::class, 'updateSection']);
        Route::post('/portfolio/reset/{section}', [PortfolioController::class, 'resetSection']);
        Route::post('/portfolio/upload', [PortfolioController::class, 'upload']);
        Route::get('/site', [SiteContentController::class, 'adminIndex']);
        Route::put('/site', [SiteContentController::class, 'updateAll']);
        Route::put('/site/{key}', [SiteContentController::class, 'updateSection']);
        Route::post('/site/reset/{key}', [SiteContentController::class, 'resetSection']);
        Route::apiResource('products', ProductController::class);
    });
});

// Legacy Chat AI agent routes kept for backwards compatibility
Route::post('/chat', [ChatController::class, 'store']);
Route::get('/chat/{id}', [ChatController::class, 'show']);
