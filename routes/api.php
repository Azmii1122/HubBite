<?php

use App\Http\Controllers\Api\Analytics\SellerAnalyticsController;
use App\Http\Controllers\Api\Analytics\SellerDashboardController;
use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Checkout\CheckoutController;
use App\Http\Controllers\Api\Menu\AdminMenuController;
use App\Http\Controllers\Api\Menu\MenuController;
use App\Http\Controllers\Api\Merchant\MerchantController;
use App\Http\Controllers\Api\Order\AdminOrderController;
use App\Http\Controllers\Api\Order\CustomerOrderController;
use App\Http\Controllers\Api\Order\SellerOrderController;
use App\Http\Controllers\Api\Profile\ProfileController;
use App\Http\Controllers\Api\Review\CustomerReviewController;
use App\Http\Controllers\Api\Review\SellerReviewController;
use App\Http\Controllers\Api\Store\AdminStoreController;
use App\Http\Controllers\Api\Store\StoreController;
use App\Http\Controllers\Api\User\UserController;
use App\Http\Controllers\Api\Voucher\AdminVoucherController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| HEALTH CHECK (Public - tanpa x-api-key)
|--------------------------------------------------------------------------
*/
Route::get('/health', fn (): JsonResponse => response()->json([
    'success' => true,
    'status' => 'ok',
    'app' => 'HubBite API',
]))->name('api.health');

/*
|--------------------------------------------------------------------------
| PROTECTED BY x-api-key HEADER
|--------------------------------------------------------------------------
*/
Route::middleware('api.key')->group(function (): void {
    /*
    |--------------------------------------------------------------------------
    | PUBLIC CATALOG (Guest & All Roles - hanya butuh x-api-key)
    |--------------------------------------------------------------------------
    */
    Route::prefix('public')->name('api.public.')->group(function (): void {
        Route::get('/catalog', [MerchantController::class, 'dashboard'])->name('catalog');
        Route::get('/warung/{slug}', [MerchantController::class, 'show'])->name('warung.show');
    });

    /*
    |--------------------------------------------------------------------------
    | AUTHENTICATION & PROFILE (Shared - Sanctum Bearer Token)
    |--------------------------------------------------------------------------
    */
    Route::prefix('auth')->name('api.auth.')->group(function (): void {
        Route::post('/register', [AuthController::class, 'register'])->name('register');
        Route::post('/login', [AuthController::class, 'login'])->name('login');

        Route::middleware('auth:sanctum')->group(function (): void {
            Route::get('/me', [AuthController::class, 'me'])->name('me');
            Route::put('/password', [AuthController::class, 'updatePassword'])->name('password');
            Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        });
    });

    Route::middleware('auth:sanctum')->prefix('profile')->name('api.profile.')->group(function (): void {
        Route::get('/', [ProfileController::class, 'show'])->name('show');
        Route::patch('/', [ProfileController::class, 'update'])->name('update');
        Route::delete('/', [ProfileController::class, 'destroy'])->name('destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | LAYER 1: PEMBELI / CUSTOMER (Role: buyer)
    |--------------------------------------------------------------------------
    */
    Route::middleware(['auth:sanctum', 'role:buyer'])->prefix('customer')->name('api.customer.')->group(function (): void {
        // Merchant & Catalog
        Route::get('/dashboard', [MerchantController::class, 'dashboard'])->name('dashboard');
        Route::get('/warung/{slug}', [MerchantController::class, 'show'])->name('warung.show');

        // Checkout, Vouchers & Payment
        Route::get('/vouchers', [CheckoutController::class, 'availableVouchers'])->name('vouchers.index');
        Route::post('/checkout/apply-voucher', [CheckoutController::class, 'applyVoucher'])->name('checkout.apply-voucher');
        Route::post('/checkout/process', [CheckoutController::class, 'process'])->name('checkout.process');
        Route::match(['post', 'patch'], '/checkout/confirm/{orderCode}', [CheckoutController::class, 'confirmPayment'])->name('checkout.confirm');
        Route::delete('/checkout/{orderCode}', [CheckoutController::class, 'cancel'])->name('checkout.cancel');
        Route::get('/checkout/success/{orderCode}', [CheckoutController::class, 'success'])->name('checkout.success');

        // Customer Orders
        Route::get('/orders', [CustomerOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [CustomerOrderController::class, 'show'])->name('orders.show');

        // Customer Reviews & Ratings
        Route::get('/reviews', [CustomerReviewController::class, 'index'])->name('reviews.index');
        Route::post('/orders/{order}/review', [CustomerReviewController::class, 'store'])->name('orders.review.store');
        Route::put('/reviews/{review}', [CustomerReviewController::class, 'update'])->name('reviews.update');
        Route::delete('/reviews/{review}', [CustomerReviewController::class, 'destroy'])->name('reviews.destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | LAYER 2: SELLER / MERCHANT (Role: merchant)
    |--------------------------------------------------------------------------
    */
    Route::middleware(['auth:sanctum', 'role:merchant'])->prefix('seller')->name('api.seller.')->group(function (): void {
        // Dashboard
        Route::get('/dashboard', [SellerDashboardController::class, 'index'])->name('dashboard');

        // Store & Settings
        Route::get('/store', [StoreController::class, 'show'])->name('store.show');
        Route::patch('/store/status', [StoreController::class, 'updateStatus'])->name('store.status');
        Route::patch('/store/crowd', [StoreController::class, 'updateCrowd'])->name('store.crowd');
        Route::patch('/store/go-live', [StoreController::class, 'goLive'])->name('store.go-live');
        Route::get('/settings', [StoreController::class, 'settings'])->name('settings.show');
        Route::get('/settings/account', [StoreController::class, 'showAccount'])->name('settings.account.show');
        Route::put('/settings/account', [StoreController::class, 'updateAccount'])->name('settings.account');
        Route::match(['put', 'patch'], '/settings/password', [StoreController::class, 'updatePassword'])->name('settings.password');
        Route::put('/settings', [StoreController::class, 'updateSettings'])->name('settings.update');

        // Menu Management
        Route::get('/menus', [MenuController::class, 'index'])->name('menus.index');
        Route::post('/menus', [MenuController::class, 'store'])->name('menus.store');
        Route::get('/menus/{menu}', [MenuController::class, 'show'])->name('menus.show');
        Route::put('/menus/{menu}', [MenuController::class, 'update'])->name('menus.update');
        Route::delete('/menus/{menu}', [MenuController::class, 'destroy'])->name('menus.destroy');
        Route::patch('/menus/{menu}/toggle', [MenuController::class, 'toggleAvailability'])->name('menus.toggle');

        // Seller Orders
        Route::get('/orders', [SellerOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/export', [SellerOrderController::class, 'export'])->name('orders.export');
        Route::get('/orders/{order}', [SellerOrderController::class, 'show'])->name('orders.show');
        Route::patch('/orders/{order}/status', [SellerOrderController::class, 'updateStatus'])->name('orders.status');
        Route::delete('/orders/{order}', [SellerOrderController::class, 'destroy'])->name('orders.destroy');

        // Analytics
        Route::get('/analytics', [SellerAnalyticsController::class, 'index'])->name('analytics.index');
        Route::get('/analytics/kitchen', [SellerAnalyticsController::class, 'kitchen'])->name('analytics.kitchen');
        Route::get('/analytics/optimization', [SellerAnalyticsController::class, 'optimization'])->name('analytics.optimization');
        Route::get('/analytics/export', [SellerAnalyticsController::class, 'export'])->name('analytics.export');

        // Reviews & Ratings
        Route::get('/reviews', [SellerReviewController::class, 'index'])->name('reviews.index');
    });

    /*
    |--------------------------------------------------------------------------
    | LAYER 3: ADMIN (Role: admin)
    |--------------------------------------------------------------------------
    */
    Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->name('api.admin.')->group(function (): void {
        // User Management
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        // Seller / Store Moderation
        Route::get('/stores', [AdminStoreController::class, 'index'])->name('stores.index');
        Route::post('/stores', [AdminStoreController::class, 'store'])->name('stores.store');
        Route::get('/stores/{store}', [AdminStoreController::class, 'show'])->name('stores.show');
        Route::put('/stores/{store}', [AdminStoreController::class, 'update'])->name('stores.update');
        Route::delete('/stores/{store}', [AdminStoreController::class, 'destroy'])->name('stores.destroy');

        // Menu Moderation (All Stores)
        Route::get('/menus', [AdminMenuController::class, 'index'])->name('menus.index');
        Route::post('/menus', [AdminMenuController::class, 'store'])->name('menus.store');
        Route::get('/menus/{menu}', [AdminMenuController::class, 'show'])->name('menus.show');
        Route::put('/menus/{menu}', [AdminMenuController::class, 'update'])->name('menus.update');
        Route::patch('/menus/{menu}/toggle', [AdminMenuController::class, 'toggleAvailability'])->name('menus.toggle');
        Route::delete('/menus/{menu}', [AdminMenuController::class, 'destroy'])->name('menus.destroy');

        // Order Management
        Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::post('/orders', [AdminOrderController::class, 'store'])->name('orders.store');
        Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::put('/orders/{order}', [AdminOrderController::class, 'update'])->name('orders.update');
        Route::delete('/orders/{order}', [AdminOrderController::class, 'destroy'])->name('orders.destroy');

        // Voucher Management
        Route::post('/vouchers/generate-code', [AdminVoucherController::class, 'generateCode'])->name('vouchers.generate-code');
        Route::get('/vouchers', [AdminVoucherController::class, 'index'])->name('vouchers.index');
        Route::post('/vouchers', [AdminVoucherController::class, 'store'])->name('vouchers.store');
        Route::get('/vouchers/{voucher}', [AdminVoucherController::class, 'show'])->name('vouchers.show');
        Route::put('/vouchers/{voucher}', [AdminVoucherController::class, 'update'])->name('vouchers.update');
        Route::patch('/vouchers/{voucher}/toggle', [AdminVoucherController::class, 'toggle'])->name('vouchers.toggle');
        Route::delete('/vouchers/{voucher}', [AdminVoucherController::class, 'destroy'])->name('vouchers.destroy');
    });
});
