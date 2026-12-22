<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Shopping Cart | AVIVO</title>
    <meta name="description" content="Products in your cart.">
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
                <nav class="steps" aria-label="Order progress"><span class="on"><i>1</i>Shopping
                        Cart</span><em>→</em><span class=""><i>2</i>Checkout</span><em>→</em><span
                        class=""><i>3</i>Order Complete</span></nav>
                <div class="crumbs"><a href="{{ route('home') }}">Home</a> / Shopping Cart</div>
            </div>
        </div>
        <section class="block">
            <div class="wrap" id="cart">

                <!-- shown when nothing is in the cart -->
                <div class="empty" id="cartEmpty">
                    Your cart is currently empty.<br>
                    <a class="btn" href="{{ route('products') }}">Return to Shop</a>
                </div>

                <!-- shown when the cart has products -->
                <div class="checkout" id="cartFull" hidden>
                    <div>
                        <table class="shop-table">
                            <thead>
                                <tr>
                                    <th></th>
                                    <th></th>
                                    <th>Product</th>
                                    <th>Price</th>
                                    <th>Quantity</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>
                            <tbody id="cartRows"></tbody>
                        </table>
                        <div class="under">
                            <a class="btn ghost" href="{{ route('products') }}">‹ Continue Shopping</a>
                            <button type="button" class="link" id="clear">Clear cart</button>
                        </div>
                    </div>

                    <aside class="totals">
                        <h2>Cart Totals</h2>
                        <dl>
                            <dt>Products</dt>
                            <dd id="cntProducts">0</dd>
                            <dt>Total quantity</dt>
                            <dd id="cntQty">0</dd>
                            <dt>Delivery &amp; installation</dt>
                            <dd>Quoted separately</dd>
                            <div id="bill" style="display:contents"></div>
                        </dl>

                        <div class="coupon" id="couponForm">
                            <input type="text" id="coupon" maxlength="20" placeholder="Coupon code"
                                aria-label="Coupon code">
                            <button type="button" class="btn ghost" id="applyCoupon">Apply</button>
                        </div>
                        <p class="coupon-on" id="couponOn" hidden>Coupon <b id="couponCode"></b> applied
                            <button type="button" class="link" id="removeCoupon">Remove</button>
                        </p>
                        <p class="coupon-note" id="couponNote" role="status"></p>

                        <a class="gold wide" href="{{ route('checkout') }}">Proceed to Checkout</a>
                        <p class="hint">No payment is taken online. Final prices are confirmed in a written quotation.
                        </p>
                    </aside>
                </div>

            </div>
        </section>
    </main>
    @include('partials.footer')
    <script src="{{ asset('js/config.js') }}"></script>
    @include('partials.catalogue-script')
    <script src="{{ asset('js/app.js') }}"></script>
    <script src="{{ asset('js/shop.js') }}"></script>
    <script>
    /* The page layout is written above in HTML. This script only fills in the product rows and the totals. */
    var esc = APP.esc,
        couponNote = '';

    function $(id) {
        return document.getElementById(id);
    }

    function row(i, k) {
        var p = APP.byId(i.id),
            price = APP.price(p, i.sel),
            unitGst = SHOP.gstOnTop(price),
            lineGst = SHOP.gstOnTop(price * i.qty);
        return '<tr>' +
            '<td class="t-remove"><button type="button" data-remove="' + k + '" aria-label="Remove ' + esc(p.name) +
            '">' + APP.icon('close') + '</button></td>' +
            '<td class="t-img"><a href="' + APP.url(p) + '"><img src="' + p.images[0] + '" alt=""></a></td>' +
            '<td class="t-name"><a href="' + APP.url(p) + '">' + esc(p.name) + '</a><small>' + esc(i.options || APP
                .subName(p.sub)) + '</small></td>' +
            '<td data-label="Price">' + APP.money(price) +
            (unitGst ? '<span class="gst-line">+ ' + APP.money(unitGst) + ' GST (' + SHOP.GST + '%)</span>' : '') + '</td>' +
            '<td data-label="Quantity"><div class="stepper">' +
            '<button type="button" data-step="-1" data-k="' + k + '" aria-label="Decrease">-</button>' +
            '<input type="number" min="1" max="999" value="' + i.qty + '" data-k="' + k + '" aria-label="Quantity">' +
            '<button type="button" data-step="1" data-k="' + k + '" aria-label="Increase">+</button></div></td>' +
            '<td data-label="Subtotal" class="amount">' + APP.money(price * i.qty) +
            (lineGst ? '<span class="gst-line">' + APP.money(price * i.qty + lineGst) + ' incl. GST</span>' : '') + '</td></tr>';
    }

    function render() {
        var c = SHOP.items();
        $('cartEmpty').hidden = c.length > 0;
        $('cartFull').hidden = !c.length;
        if (!c.length) return;

        var bill = SHOP.bill(APP.total(c), SHOP.coupon());
        $('cartRows').innerHTML = c.map(row).join('');
        $('cntProducts').textContent = c.length;
        $('cntQty').textContent = SHOP.quantity(c);
        $('bill').innerHTML = SHOP.billRows(bill);

        $('couponForm').hidden = !!bill.code;
        $('couponOn').hidden = !bill.code;
        $('couponCode').textContent = bill.code;
        $('couponNote').textContent = couponNote || (SHOP.coupon() && !bill.code ? SHOP.couponError(SHOP.coupon(), bill
            .subtotal) : '');
    }

    function setQty(k, v) {
        var c = SHOP.items();
        c[k].qty = SHOP.clamp(v);
        APP.write('enquiry', c);
        render();
    }

    $('cart').onclick = function(e) {
        var t = e.target.closest('button');
        if (!t) return;
        if (t.dataset.remove) {
            var c = SHOP.items();
            c.splice(+t.dataset.remove, 1);
            APP.write('enquiry', c);
            render();
        }
        if (t.id === 'applyCoupon') {
            var code = $('coupon').value.trim().toUpperCase();
            couponNote = code ? SHOP.couponError(code, APP.total(SHOP.items())) : 'Enter a coupon code.';
            if (!couponNote) SHOP.save('coupon', code);
            render();
        }
        if (t.id === 'removeCoupon') {
            SHOP.save('coupon', '');
            couponNote = '';
            render();
        }
        if (t.dataset.step) {
            var items = SHOP.items(),
                k = +t.dataset.k;
            /* "-" at quantity 1 removes the product */
            if (+t.dataset.step < 0 && items[k].qty <= 1) {
                items.splice(k, 1);
                APP.write('enquiry', items);
                render();
            } else {
                setQty(k, items[k].qty + +t.dataset.step);
            }
        }
        if (t.id === 'clear' && confirm('Remove all products from your cart?')) {
            APP.write('enquiry', []);
            render();
        }
    };
    $('cart').onkeydown = function(e) {
        if (e.key === 'Enter' && e.target.id === 'coupon') $('applyCoupon').click();
    };
    $('cart').onchange = function(e) {
        if (e.target.dataset.k) setQty(+e.target.dataset.k, e.target.value);
    };
    window.addEventListener('storage', render);
    window.addEventListener('pageshow', function(e) {
        if (e.persisted) render();
    });
    render();
    </script>
</body>

</html>