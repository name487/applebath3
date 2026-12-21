<?php

use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\EnquiryController;
use App\Http\Controllers\OrderController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::view('/', 'pages.home')->name('home');

/*
| Plain content pages: the URL path, the view in resources/views/pages and the route name are the same.
*/
$pages = [
    'about', 'cart', 'certificates', 'contact', 'customize', 'find-your-fit', 'hydrotherapy', 'news',
    'our-story', 'plumbing-guide', 'privacy-policy', 'product', 'product-care', 'products', 'professionals',
    'projects', 'steam', 'terms-and-conditions', 'thank-you', 'video-demo', 'warranty', 'wishlist',
];

foreach ($pages as $page) {
    Route::view($page, "pages.{$page}")->name($page);
}

Route::get('checkout', [CheckoutController::class, 'show'])->name('checkout');

Route::middleware('throttle:10,1')->group(function () {
    Route::post('orders', [OrderController::class, 'store'])->name('orders.store');
    Route::post('enquiries', [EnquiryController::class, 'store'])->name('enquiries.store');
});

/*
| The site used to be served as plain PHP files (products.php?cat=bathtubs). Send old links,
| bookmarks and search results to the new address, keeping the query string.
*/
Route::get('{page}.php', function (Request $request, string $page) {
    $target = $page === 'index' ? url('/') : url($page);
    $query = $request->getQueryString();

    return redirect($query ? "{$target}?{$query}" : $target, 301);
})->whereIn('page', [...$pages, 'checkout', 'index']);
