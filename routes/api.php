<?php

use App\Http\Controllers\Api\EmailRegistrationController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ReferralCodeController;
use App\Http\Controllers\Api\ReferralCommissionController;
use App\Http\Controllers\Api\ServerTimeController;
use App\Http\Controllers\Api\SocialAuthController;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/server-time', [ServerTimeController::class, 'show'])->name('api.server-time');

Route::prefix('products')->group(function (): void {
    Route::get('categories', [ProductController::class, 'categories'])->name('api.products.categories');
    Route::get('list', [ProductController::class, 'index'])->name('api.products.list');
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
    Route::get('/', function (Request $request) {
        return ApiResponse::success($request->user());
    })->name('api.user');

    Route::prefix('profile')->group(function (): void {
        Route::post('update', [ProfileController::class, 'update'])
            ->name('api.user.profile.update');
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
