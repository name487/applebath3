<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CertificateController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EnquiryController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\OptionSetController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductPageController;
use App\Http\Controllers\Admin\ServiceRequestController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\ShipmentController;
use App\Http\Controllers\Admin\SubcategoryController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin panel
|--------------------------------------------------------------------------
|
| Staff sign in at /admin/login. Accounts are created with php artisan admin:create
| or under Staff in the panel; there is no public sign-up.
|
*/

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest:web')->group(function () {
        Route::get('login', [LoginController::class, 'create'])->name('login');
        Route::post('login', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
    });

    Route::middleware('auth:web')->group(function () {
        Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('orders/export', [OrderController::class, 'export'])->name('orders.export');
        Route::resource('orders', OrderController::class)->only(['index', 'show', 'update']);
        Route::post('orders/{order}/paid', [OrderController::class, 'markPaid'])->name('orders.paid');
        Route::get('orders/{order}/invoice', [InvoiceController::class, 'show'])->name('orders.invoice');

        Route::prefix('orders/{order}/shiprocket')->name('orders.shipment.')->group(function () {
            Route::post('/', [ShipmentController::class, 'store'])->name('store');
            Route::post('courier', [ShipmentController::class, 'assignCourier'])->name('courier');
            Route::post('pickup', [ShipmentController::class, 'schedulePickup'])->name('pickup');
            Route::post('label', [ShipmentController::class, 'label'])->name('label');
            Route::post('track', [ShipmentController::class, 'track'])->name('track');
            Route::delete('/', [ShipmentController::class, 'destroy'])->name('destroy');
        });

        Route::get('requests', [ServiceRequestController::class, 'index'])->name('requests.index');
        Route::put('requests/{serviceRequest}', [ServiceRequestController::class, 'update'])->name('requests.update');
        Route::get('requests/{serviceRequest}/photos/{index}', [ServiceRequestController::class, 'photo'])
            ->whereNumber('index')->name('requests.photo');

        Route::get('enquiries/export', [EnquiryController::class, 'export'])->name('enquiries.export');
        Route::resource('enquiries', EnquiryController::class)->only(['index', 'show', 'update']);

        Route::resource('customers', CustomerController::class)->only(['index', 'show']);

        Route::post('products/description-image', [ProductController::class, 'descriptionImage'])->name('products.description-image');
        Route::resource('products', ProductController::class)->except(['show']);
        Route::resource('option-sets', OptionSetController::class)->except(['show']);
        Route::get('product-page', [ProductPageController::class, 'edit'])->name('product-page.edit');
        Route::put('product-page', [ProductPageController::class, 'update'])->name('product-page.update');
        Route::resource('categories', CategoryController::class)->except(['show']);
        Route::resource('subcategories', SubcategoryController::class)->except(['index', 'show']);
        Route::resource('coupons', CouponController::class)->except(['show']);
        Route::post('certificates/{certificate}/duplicate', [CertificateController::class, 'duplicate'])->name('certificates.duplicate');
        Route::resource('certificates', CertificateController::class)->except(['show']);
        Route::resource('banners', BannerController::class)->except(['show']);

        Route::prefix('{type}')->whereIn('type', ['projects', 'news'])->name('posts.')->group(function () {
            Route::get('/', [PostController::class, 'index'])->name('index');
            Route::get('create', [PostController::class, 'create'])->name('create');
            Route::post('/', [PostController::class, 'store'])->name('store');
            Route::get('{post}/edit', [PostController::class, 'edit'])->name('edit');
            Route::put('{post}', [PostController::class, 'update'])->name('update');
            Route::delete('{post}', [PostController::class, 'destroy'])->name('destroy');
        });

        Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');

        Route::resource('users', UserController::class)->only(['index', 'create', 'store', 'destroy']);

        Route::get('account', [AccountController::class, 'edit'])->name('account.edit');
        Route::put('account', [AccountController::class, 'update'])->name('account.update');
    });
});
