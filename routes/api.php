<?php

use App\Http\Controllers\Api\AddressController;
use App\Http\Controllers\Api\BannerController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\EmailRegistrationController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ReferralCodeController;
use App\Http\Controllers\Api\ReferralCommissionController;
use App\Http\Controllers\Api\ServerTimeController;
use App\Http\Controllers\Api\ShippingSlotController;
use App\Http\Controllers\Api\SocialAuthController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\VoucherController;
use App\Http\Controllers\Api\WilayahController;
use Illuminate\Support\Facades\Route;

Route::get('/server-time', [ServerTimeController::class, 'show'])->name('api.server-time');

Route::prefix('products')->group(function (): void {
    Route::get('categories', [ProductController::class, 'categories'])->name('api.products.categories');
    Route::get('list', [ProductController::class, 'index'])->name('api.products.list');
});

Route::prefix('banners')->group(function (): void {
    Route::get('/', [BannerController::class, 'index'])->name('api.banners.index');
    Route::post('show', [BannerController::class, 'show'])->name('api.banners.show');
});

Route::prefix('auth')->group(function (): void {
    Route::get('google/url', [SocialAuthController::class, 'googleUrl'])->name('api.auth.google.url');
    Route::post('google', [SocialAuthController::class, 'google'])->name('api.auth.google');
    Route::post('register', [EmailRegistrationController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('api.auth.register');
    // Apple sign-in is disabled for now.
    // Route::post('apple', [SocialAuthController::class, 'apple'])->name('api.auth.apple');
});

Route::middleware('auth:sanctum')->prefix('user')->group(function (): void {
    Route::prefix('profile')->group(function (): void {
        Route::get('/', [ProfileController::class, 'show'])
            ->name('api.user.profile');

        Route::post('update', [ProfileController::class, 'update'])
            ->name('api.user.profile.update');
    });

    Route::prefix('cart')->group(function (): void {
        Route::get('/', [CartController::class, 'show'])->name('api.user.cart');
        Route::post('add', [CartController::class, 'add'])->name('api.user.cart.add');
        Route::post('item/update', [CartController::class, 'update'])->name('api.user.cart.item.update');
        Route::post('item/note', [CartController::class, 'note'])->name('api.user.cart.item.note');
        Route::post('item/remove', [CartController::class, 'remove'])->name('api.user.cart.item.remove');
        Route::post('voucher', [CartController::class, 'applyVoucher'])->name('api.user.cart.voucher');
        Route::post('voucher/remove', [CartController::class, 'removeVoucher'])->name('api.user.cart.voucher.remove');
        Route::post('points', [CartController::class, 'applyPoints'])->name('api.user.cart.points');
        Route::post('points/remove', [CartController::class, 'removePoints'])->name('api.user.cart.points.remove');
        Route::post('shipping', [CartController::class, 'shipping'])->name('api.user.cart.shipping');
        Route::get('shipping/slots', [ShippingSlotController::class, 'index'])->name('api.user.cart.shipping.slots');
        Route::post('checkout', [CartController::class, 'checkout'])->name('api.user.cart.checkout');
    });

    Route::prefix('transactions')->group(function (): void {
        Route::get('/', [TransactionController::class, 'index'])->name('api.user.transactions');
        Route::get('show', [TransactionController::class, 'show'])->name('api.user.transactions.show');
        Route::post('payment-proof', [TransactionController::class, 'uploadPaymentProof'])->name('api.user.transactions.payment-proof');
    });

    Route::get('vouchers', [VoucherController::class, 'index'])->name('api.user.vouchers');

    Route::get('wilayah', [WilayahController::class, 'index'])->name('api.user.wilayah');

    Route::prefix('addresses')->group(function (): void {
        Route::get('/', [AddressController::class, 'index'])->name('api.user.addresses');
        Route::post('/', [AddressController::class, 'store'])->name('api.user.addresses.store');
        Route::post('update', [AddressController::class, 'update'])->name('api.user.addresses.update');
        Route::post('default', [AddressController::class, 'makeDefault'])->name('api.user.addresses.default');
        Route::post('delete', [AddressController::class, 'destroy'])->name('api.user.addresses.delete');
    });

    Route::prefix('referral')->group(function (): void {
        Route::get('show', [ReferralCodeController::class, 'show'])
            ->middleware('marketing')
            ->name('api.user.referral.show');

        Route::post('code-check', [ReferralCodeController::class, 'check'])
            ->name('api.user.referral.code-check');

        Route::get('commission', [ReferralCommissionController::class, 'show'])
            ->middleware('marketing')
            ->name('api.user.referral.commission');
    });
});
