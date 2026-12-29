<?php

use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\EnquiryController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ShippingWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

Route::view('/', 'pages.home')->name('home');

Route::view('/products', 'pages.products')->name('products');
Route::view('/product', 'pages.product')->name('product');
Route::view('/wishlist', 'pages.wishlist')->name('wishlist');
Route::view('/cart', 'pages.cart')->name('cart');
Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout');
Route::view('/thank-you', 'pages.thank-you')->name('thank-you');

/*
|--------------------------------------------------------------------------
| Product guides
|--------------------------------------------------------------------------
*/

Route::view('/customize', 'pages.customize')->name('customize');
Route::view('/find-your-fit', 'pages.find-your-fit')->name('find-your-fit');
Route::view('/hydrotherapy', 'pages.hydrotherapy')->name('hydrotherapy');
Route::view('/steam', 'pages.steam')->name('steam');
Route::view('/sauna', 'pages.sauna')->name('sauna');
Route::view('/video-demo', 'pages.video-demo')->name('video-demo');
Route::view('/plumbing-guide', 'pages.plumbing-guide')->name('plumbing-guide');
Route::view('/product-care', 'pages.product-care')->name('product-care');
Route::view('/warranty', 'pages.warranty')->name('warranty');

/*
|--------------------------------------------------------------------------
| Company
|--------------------------------------------------------------------------
*/

Route::view('/about', 'pages.about')->name('about');
Route::view('/our-story', 'pages.our-story')->name('our-story');
Route::view('/projects', 'pages.projects')->name('projects');
Route::view('/certificates', 'pages.certificates')->name('certificates');
Route::view('/news', 'pages.news')->name('news');
Route::view('/professionals', 'pages.professionals')->name('professionals');
Route::view('/contact', 'pages.contact')->name('contact');

/*
|--------------------------------------------------------------------------
| Legal
|--------------------------------------------------------------------------
*/

Route::view('/privacy-policy', 'pages.privacy-policy')->name('privacy-policy');
Route::view('/terms-and-conditions', 'pages.terms-and-conditions')->name('terms-and-conditions');

/*
|--------------------------------------------------------------------------
| Catalogue data
|--------------------------------------------------------------------------
|
| Products, prices, categories, coupons and site details for the pages'
| JavaScript, generated from the database.
|
*/

Route::get('/catalogue-script', [CatalogueController::class, 'script'])->name('catalogue.script');

/*
|--------------------------------------------------------------------------
| Form submissions
|--------------------------------------------------------------------------
|
| Checkout and the contact forms post here. Each address may send 10 orders and
| 5 messages a minute; the hidden honeypot field and the form timer catch bots
| (see App\Http\Middleware\GuardForms).
|
*/

Route::middleware('guard.forms')->group(function () {
    Route::post('/orders', [OrderController::class, 'store'])->middleware('throttle:orders')->name('orders.store');
    Route::post('/enquiries', [EnquiryController::class, 'store'])->middleware('throttle:enquiries')->name('enquiries.store');
});

/*
|--------------------------------------------------------------------------
| Online payment (Razorpay)
|--------------------------------------------------------------------------
|
| The checkout and the customer's order page start, confirm or give up an
| online payment here. Razorpay also reports payments to the webhook.
|
*/

Route::middleware(['guard.forms', 'throttle:payments'])->prefix('orders/{reference}/payment')->name('payments.')->group(function () {
    Route::post('start', [PaymentController::class, 'start'])->name('start');
    Route::post('verify', [PaymentController::class, 'verify'])->name('verify');
    Route::post('cod', [PaymentController::class, 'cashOnDelivery'])->name('cod');
});

Route::post('/razorpay/webhook', [PaymentController::class, 'webhook'])->name('razorpay.webhook');
/* Shiprocket tracking updates. Shiprocket refuses webhook addresses with "shiprocket" in them. */
Route::post('/delivery-updates', ShippingWebhookController::class)->name('shipping.webhook');

/*
|--------------------------------------------------------------------------
| Old .php addresses
|--------------------------------------------------------------------------
|
| The site used to be served as plain PHP files (products.php?cat=bathtubs).
| Old links and bookmarks are sent permanently to the new address, keeping
| the query string. Add a line here if you rename a page above.
|
*/

$oldAddresses = [
    'index' => 'home',
    'products' => 'products',
    'product' => 'product',
    'wishlist' => 'wishlist',
    'cart' => 'cart',
    'checkout' => 'checkout',
    'thank-you' => 'thank-you',
    'customize' => 'customize',
    'find-your-fit' => 'find-your-fit',
    'hydrotherapy' => 'hydrotherapy',
    'steam' => 'steam',
    'sauna' => 'sauna',
    'video-demo' => 'video-demo',
    'plumbing-guide' => 'plumbing-guide',
    'product-care' => 'product-care',
    'warranty' => 'warranty',
    'about' => 'about',
    'our-story' => 'our-story',
    'projects' => 'projects',
    'certificates' => 'certificates',
    'news' => 'news',
    'professionals' => 'professionals',
    'contact' => 'contact',
    'privacy-policy' => 'privacy-policy',
    'terms-and-conditions' => 'terms-and-conditions',
];

Route::get('/{page}.php', function (Request $request, string $page) use ($oldAddresses) {
    $target = route($oldAddresses[$page]);
    $query = $request->getQueryString();

    return redirect($query ? "{$target}?{$query}" : $target, 301);
})->whereIn('page', array_keys($oldAddresses))->name('legacy');

require __DIR__.'/account.php';
require __DIR__.'/admin.php';

/*
|--------------------------------------------------------------------------
| Caches (for hosting without a command line)
|--------------------------------------------------------------------------
|
| Only for staff signed in to the admin panel; visitors are sent to the admin
| sign-in. Run route-cache and config-cache again after every update.
|
*/

Route::middleware('auth:web')->group(function () {
    // Clear application cache:
    Route::get('/clear-cache', function () {
        Artisan::call('cache:clear');

        return 'Application cache has been cleared';
    })->name('cache.clear');

    // Cache routes (makes the site faster; run again after changing routes):
    Route::get('/route-cache', function () {
        Artisan::call('route:cache');

        return 'Routes have been cached';
    })->name('cache.routes');

    // Cache config (makes the site faster; run again after changing .env):
    Route::get('/config-cache', function () {
        Artisan::call('config:cache');

        return 'Config has been cached';
    })->name('cache.config');

    // Clear view cache:
    Route::get('/view-clear', function () {
        Artisan::call('view:clear');

        return 'View cache has been cleared';
    })->name('cache.views');
});

/* Any other address: the 404 page, with the session (sign-in, cart) like every other page. */
Route::fallback(fn () => response()->view('errors.404', [], 404));
