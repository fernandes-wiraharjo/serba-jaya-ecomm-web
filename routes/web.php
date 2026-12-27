<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\ApiClientController;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GfImportController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\SetupController;
use App\Http\Controllers\Admin\ShippingClosedDateController;
use App\Http\Controllers\Admin\ShippingRateController;
use App\Http\Controllers\Admin\ShippingSlotController;
use App\Http\Controllers\Admin\StoreBankAccountController;
use App\Http\Controllers\Admin\StoreSettingController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VoucherController;
use App\Http\Controllers\Admin\WilayahController;
use App\Http\Controllers\Api\SocialAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/auth/google/callback', [SocialAuthController::class, 'googleCallback'])
    ->middleware('throttle:10,1')
    ->name('auth.google.callback');

Route::get('/', function () {
    return redirect()->route('admin.dashboard');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('admin.access:setup')->group(function () {
        Route::get('setup', [SetupController::class, 'create'])->name('setup');
        Route::post('setup', [SetupController::class, 'store'])
            ->middleware('throttle:6,1')
            ->name('setup.store');
    });

    Route::middleware('admin.access:unauthenticated')->group(function () {
        Route::get('login', [LoginController::class, 'create'])->name('login');
        Route::post('login', [LoginController::class, 'store'])->name('login.store');
    });

    Route::middleware(['admin.access:authenticated', 'auth:admin'])->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

        Route::resource('admins', AdminController::class)->except(['show']);
        Route::post('banners/reorder', [BannerController::class, 'reorder'])->name('banners.reorder');
        Route::resource('banners', BannerController::class)->except(['show']);
        Route::resource('vouchers', VoucherController::class)->except(['show']);
        Route::get('store', [StoreSettingController::class, 'edit'])->name('store.edit');
        Route::put('store', [StoreSettingController::class, 'update'])->name('store.update');
        Route::resource('store-bank-accounts', StoreBankAccountController::class)->except(['index', 'show']);
        Route::resource('shipping-rates', ShippingRateController::class)->except(['show']);
        Route::get('shipping-slots', [ShippingSlotController::class, 'index'])->name('shipping-slots.index');
        Route::put('shipping-slots/settings', [ShippingSlotController::class, 'updateSetting'])->name('shipping-slots.settings');
        Route::resource('shipping-closed-dates', ShippingClosedDateController::class)->except(['index', 'show']);

        Route::prefix('wilayah')->name('wilayah.')->group(function (): void {
            Route::get('/', [WilayahController::class, 'index'])->name('index');
            Route::get('children', [WilayahController::class, 'children'])->name('children');
            Route::get('search', [WilayahController::class, 'search'])->name('search');
            Route::post('sync', [WilayahController::class, 'sync'])->name('sync');
            Route::put('/', [WilayahController::class, 'update'])->name('update');
        });

        Route::prefix('products')->name('products.')->group(function (): void {
            Route::get('/', [ProductController::class, 'index'])->name('index');
            Route::get('{product}/edit', [ProductController::class, 'edit'])->name('edit');
            Route::put('{product}', [ProductController::class, 'update'])->name('update');
        });

        Route::prefix('categories')->name('categories.')->group(function (): void {
            Route::get('/', [CategoryController::class, 'index'])->name('index');
            Route::get('{group}', [CategoryController::class, 'edit'])->whereNumber('group')->name('edit');
            Route::put('{group}', [CategoryController::class, 'update'])->whereNumber('group')->name('update');
        });

        Route::get('gf/import', [GfImportController::class, 'create'])->name('gf.import');
        Route::post('gf/import', [GfImportController::class, 'store'])->name('gf.import.store');

        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::get('transactions', [TransactionController::class, 'index'])->name('transactions.index');
        Route::get('transactions/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');
        Route::post('transactions/{transaction}/approve', [TransactionController::class, 'approve'])->name('transactions.approve');
        Route::post('transactions/{transaction}/reject', [TransactionController::class, 'reject'])->name('transactions.reject');
        Route::post('transactions/{transaction}/ship', [TransactionController::class, 'ship'])->name('transactions.ship');
        Route::post('transactions/{transaction}/finish', [TransactionController::class, 'finish'])->name('transactions.finish');
        Route::post('users/{user}/upgrade', [UserController::class, 'upgrade'])->name('users.upgrade');

        Route::post('api-clients/{api_client}/regenerate', [ApiClientController::class, 'regenerate'])
            ->name('api-clients.regenerate');
        Route::resource('api-clients', ApiClientController::class)->except(['show']);
    });
});
