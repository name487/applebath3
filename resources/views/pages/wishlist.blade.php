<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Wishlist | AVIVO</title>
    <meta name="description" content="Products you have saved.">
    <link rel="icon" href="{{ asset('images/brand/avivo-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500;600&family=Marcellus&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/shop.css') }}">
</head>

<body>
    @include('partials.header')
    <main>
        <div class="banner shop-banner">
            <div class="wrap">
                <h1>Wishlist</h1>
                <div class="crumbs"><a href="{{ route('home') }}">Home</a> / Wishlist</div>
            </div>
        </div>
        <section class="block">
            <div class="wrap" id="wish">

                <!-- shown when nothing is saved -->
                <div class="empty" id="wishEmpty">
                    Your wishlist is empty. Tap the heart on any product to save it here.<br>
                    <a class="btn" href="{{ route('products') }}">Return to Shop</a>
                </div>

                <!-- shown when products are saved -->
                <div id="wishFull" hidden>
                    <table class="shop-table">
                        <thead>
                            <tr>
                                <th></th>
                                <th></th>
                                <th>Product</th>
                                <th>Size</th>
                                <th>Price</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="wishRows"></tbody>
                    </table>
                    <div class="under">
                        <a class="btn ghost" href="{{ route('products') }}">‹ Continue Shopping</a>
                        <button type="button" class="link" id="clear">Clear wishlist</button>
                    </div>
                </div>

            </div>
        </section>
    </main>
    @include('partials.footer')
    <script src="{{ asset('js/config.js') }}"></script>
    <script src="{{ asset('js/products-data.js') }}"></script>
    <script src="{{ asset('js/prices.js') }}"></script>
    <script src="{{ asset('js/app.js') }}"></script>
    <script src="{{ asset('js/shop.js') }}"></script>
    <script>
    /* The page layout is written above in HTML. This script only fills in the saved product rows. */
    var esc = APP.esc;

    function $(id) {
        return document.getElementById(id);
    }

    function row(p) {
        var size = p.sizes.length ?
            esc(APP.sizeText(p.sizes[0])) + (p.sizes.length > 1 ? ' + ' + (p.sizes.length - 1) + ' more' : '') : '-';
        return '<tr>' +
            '<td class="t-remove"><button type="button" data-wish="' + p.id + '" aria-label="Remove ' + esc(p.name) +
            '">' + APP.icon('close') + '</button></td>' +
            '<td class="t-img"><a href="' + APP.url(p) + '"><img src="' + p.images[0] + '" alt=""></a></td>' +
            '<td class="t-name"><a href="' + APP.url(p) + '">' + esc(p.name) + '</a><small>' + esc(APP.subName(p.sub)) +
            '</small></td>' +
            '<td data-label="Size">' + size + '</td>' +
            '<td data-label="Price" class="amount">' + APP.money(APP.price(p)) + '</td>' +
            '<td class="t-act"><a class="btn view" href="' + APP.url(p) + '">View Details</a>' + APP.contactButtons(p) +
            '</td></tr>';
    }

    function render() {
        var items = APP.read('wishlist').map(APP.byId).filter(Boolean);
        $('wishEmpty').hidden = items.length > 0;
        $('wishFull').hidden = !items.length;
        $('wishRows').innerHTML = items.map(row).join('');
    }

    $('clear').addEventListener('click', function() {
        if (confirm('Remove all products from your wishlist?')) {
            APP.write('wishlist', []);
            render();
        }
    });
    document.addEventListener('wishlist', render);
    window.addEventListener('storage', render);
    render();
    </script>
</body>

</html>