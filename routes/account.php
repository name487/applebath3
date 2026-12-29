<?php

use App\Http\Controllers\Account\DashboardController;
use App\Http\Controllers\Account\EmailVerificationController;
use App\Http\Controllers\Account\EnquiryController;
use App\Http\Controllers\Account\LoginController;
use App\Http\Controllers\Account\OrderController;
use App\Http\Controllers\Account\PasswordController;
use App\Http\Controllers\Account\PasswordResetController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Account\RegisterController;
use App\Http\Controllers\Account\ServiceRequestController;
use App\Http\Controllers\Account\WishlistController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Customer accounts
|--------------------------------------------------------------------------
|
| Shoppers register and sign in here to see their orders and keep their
| details for checkout. They use the "customer" guard, so a customer
| account never opens the admin panel.
|
*/

Route::middleware('guest:customer')->group(function () {
    Route::get('register', [RegisterController::class, 'create'])->name('register');
    Route::post('register', [RegisterController::class, 'store'])->middleware(['guard.forms', 'throttle:register'])->name('register.store');

    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->middleware(['guard.forms', 'throttle:login'])->name('login.store');

    Route::get('forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('forgot-password', [PasswordResetController::class, 'email'])->middleware(['guard.forms', 'throttle:password-reset'])->name('password.email');
    Route::get('reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('reset-password', [PasswordResetController::class, 'update'])->middleware(['guard.forms', 'throttle:password-reset'])->name('password.store');
});

Route::middleware('auth:customer')->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('verify-email', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('verify-email/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('verify-email', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:6,1')->name('verification.send');

    Route::prefix('account')->name('account.')->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{reference}', [OrderController::class, 'show'])->name('orders.show');
        Route::post('orders/{reference}/requests', [ServiceRequestController::class, 'store'])
            ->middleware(['guard.forms', 'throttle:service-requests'])->name('orders.requests.store');
        Route::delete('orders/{reference}/requests/{serviceRequest}', [ServiceRequestController::class, 'destroy'])
            ->name('orders.requests.destroy');

        Route::get('enquiries', [EnquiryController::class, 'index'])->name('enquiries.index');

        Route::put('wishlist', [WishlistController::class, 'update'])->middleware('throttle:account')->name('wishlist.update');

        Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [ProfileController::class, 'update'])->middleware('throttle:account')->name('profile.update');
        Route::delete('profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

        Route::get('password', [PasswordController::class, 'edit'])->name('password.edit');
        Route::put('password', [PasswordController::class, 'update'])->middleware(['throttle:account'])->name('password.update');
    });
});
