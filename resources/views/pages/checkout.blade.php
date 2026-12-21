<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Checkout | AVIVO</title>
    <meta name="description" content="Enter your details to place an order request.">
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
                <nav class="steps" aria-label="Order progress"><a href="{{ route('cart') }}" class="done"><i>1</i>Shopping
                        Cart</a><em>→</em><span class="on"><i>2</i>Checkout</span><em>→</em><span class=""><i>3</i>Order
                        Complete</span></nav>
                <div class="crumbs"><a href="{{ route('home') }}">Home</a> / Checkout</div>
            </div>
        </div>
        <section class="block">
            <div class="wrap" id="area">
                <form id="form" class="checkout">
                    <div>
                        <h2>Billing &amp; Delivery Details</h2>
                        <div class="row2">
                            <div class="field"><label for="f-name">Full name <b>*</b></label><input id="f-name"
                                    name="name" type="text" required autocomplete="name" maxlength="80"></div>
                            <div class="field"><label for="f-company">Company name <span>(optional)</span></label><input
                                    id="f-company" name="company" type="text" autocomplete="organization"
                                    maxlength="100"></div>
                            <div class="field"><label for="f-phone">Phone <b>*</b></label><input id="f-phone"
                                    name="phone" type="tel" required autocomplete="tel" pattern="\+?[0-9 \-]{10,16}"
                                    title="Enter a valid phone number"></div>
                            <div class="field"><label for="f-email">Email address <b>*</b></label><input id="f-email"
                                    name="email" type="email" required autocomplete="email" maxlength="100"></div>
                            <div class="field full"><label for="f-address">Street address <b>*</b></label><input
                                    id="f-address" name="address" type="text" required autocomplete="street-address"
                                    maxlength="200"></div>
                            <div class="field"><label for="f-city">Town / City <b>*</b></label><input id="f-city"
                                    name="city" type="text" required autocomplete="address-level2" maxlength="60"></div>
                            <div class="field"><label for="f-state">State <b>*</b></label><select id="f-state"
                                    name="state" required autocomplete="address-level1">
                                    <option value="">Select a state</option>
                                    <option>Andhra Pradesh</option>
                                    <option>Arunachal Pradesh</option>
                                    <option>Assam</option>
                                    <option>Bihar</option>
                                    <option>Chhattisgarh</option>
                                    <option>Goa</option>
                                    <option>Gujarat</option>
                                    <option>Haryana</option>
                                    <option>Himachal Pradesh</option>
                                    <option>Jharkhand</option>
                                    <option>Karnataka</option>
                                    <option>Kerala</option>
                                    <option>Madhya Pradesh</option>
                                    <option>Maharashtra</option>
                                    <option>Manipur</option>
                                    <option>Meghalaya</option>
                                    <option>Mizoram</option>
                                    <option>Nagaland</option>
                                    <option>Odisha</option>
                                    <option>Punjab</option>
                                    <option>Rajasthan</option>
                                    <option>Sikkim</option>
                                    <option>Tamil Nadu</option>
                                    <option>Telangana</option>
                                    <option>Tripura</option>
                                    <option>Uttar Pradesh</option>
                                    <option>Uttarakhand</option>
                                    <option>West Bengal</option>
                                    <option>Andaman and Nicobar Islands</option>
                                    <option>Chandigarh</option>
                                    <option>Dadra and Nagar Haveli and Daman and Diu</option>
                                    <option>Delhi</option>
                                    <option>Jammu and Kashmir</option>
                                    <option>Ladakh</option>
                                    <option>Lakshadweep</option>
                                    <option>Puducherry</option>
                                    <option>Outside India</option>
                                </select></div>
                            <div class="field"><label for="f-pin">PIN / Postal code <b>*</b></label><input id="f-pin"
                                    name="pin" type="text" required autocomplete="postal-code" inputmode="numeric"
                                    pattern="[A-Za-z0-9 \-]{4,10}" title="Enter a valid PIN or postal code"></div>
                            <div class="field"><label for="f-gstin">GSTIN <span>(optional)</span></label><input
                                    id="f-gstin" name="gstin" type="text" maxlength="15" pattern="[0-9A-Za-z]{15}"
                                    title="GSTIN has 15 letters and digits"></div>
                            <div class="field"><label for="f-floor">Floor</label><input id="f-floor" name="floor"
                                    type="text" maxlength="30"></div>
                            <div class="field"><label for="f-lift">Lift available</label><input id="f-lift" name="lift"
                                    type="text" maxlength="60" placeholder="For example: yes, 6 person lift"></div>
                            <div class="field full"><label class="check"><input type="checkbox" name="install"
                                        value="Yes"> I
                                    need installation assistance</label></div>
                            <div class="field full"><label for="f-notes">Order notes
                                    <span>(optional)</span></label><textarea id="f-notes" name="notes" rows="4"
                                    maxlength="600"
                                    placeholder="Colour preference, site details, preferred delivery time"></textarea>
                            </div>
                        </div>

                        <div class="ready">
                            <h3>Is your bathroom ready?</h3>
                            <p class="note">Our team checks these on a call before dispatch, so installation takes one
                                visit.</p>
                            <label class="check"><input type="checkbox" name="ready_water" value="Yes">
                                <span>Water inlet and drain point at the tub position</span></label>
                            <label class="check"><input type="checkbox" name="ready_floor" value="Yes">
                                <span>Floor tiled and level</span></label>
                            <label class="check"><input type="checkbox" name="ready_power" value="Yes">
                                <span>Power socket within 1.5 m (whirlpool models)</span></label>
                            <label class="check"><input type="checkbox" name="ready_geyser" value="Yes">
                                <span>Geyser of 35 litres or more</span></label>
                            <div class="ready-buttons">
                                <label class="btn ghost">Upload bathroom photos<input type="file" id="photos"
                                        accept="image/*" multiple></label>
                                <a class="btn ghost" href="{{ route('plumbing-guide') }}" target="_blank">Plumbing guide</a>
                            </div>
                            <div id="thumbs" class="thumbs"></div>
                            <p class="note" id="photo-note" role="status"></p>
                        </div>

                        <fieldset class="slots">
                            <legend>Pick an installation day</legend>
                            <div class="days">
                                @foreach ($installationDays as $day)
                                <label><input type="radio" name="day"
                                        value="{{ $day->format('D, j M Y') }}"><span>{{ $day->format('D') }}
                                        <b>{{ $day->format('j') }}</b>{{ $day->format('M') }}</span></label>
                                @endforeach
                            </div>
                            <div class="times">
                                <label><input type="radio" name="slot" value="Morning, 9 to 1" checked><span>Morning, 9
                                        to
                                        1</span></label>
                                <label><input type="radio" name="slot" value="Afternoon, 1 to 6"><span>Afternoon, 1 to
                                        6</span></label>
                            </div>
                            <p class="note">This is your preferred day. Our team confirms it with you.</p>
                        </fieldset>
                    </div>
                    <aside class="totals">
                        <h2>Your Order</h2>
                        <div id="summary"></div>
                        <div class="pay"><b>Payment</b>
                            <p>No payment is taken online. Our team will send a written quotation with prices, taxes,
                                delivery
                                charges and payment terms.</p>
                        </div><label class="check"><input type="checkbox" required> <span>I have read and agree to the
                                <a href="{{ route('terms-and-conditions') }}" target="_blank">terms and conditions</a> and <a
                                    href="{{ route('privacy-policy') }}" target="_blank">privacy policy</a>
                                <b>*</b></span></label><button class="gold wide" type="submit">Place Order
                            Request</button>
                    </aside>
                </form>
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
    var form = document.getElementById('form'),
        esc = APP.esc,
        KEY = 'checkoutDetails';

    function render() {
        var c = SHOP.items();
        if (!c.length) {
            document.getElementById('area').innerHTML = SHOP.empty(
                'Your cart is empty, so there is nothing to check out.');
            return false;
        }
        document.getElementById('summary').innerHTML = '<ul class="summary-list">' + c.map(function(i) {
                var p = APP.byId(i.id);
                return '<li><img src="' + p.images[0] + '" alt=""><div>' + esc(p.name) + ' <b>× ' + i.qty +
                    '</b><small>' + esc(i.options || APP.subName(p.sub)) +
                    '</small></div><strong class="line-price">' +
                    APP.money(APP.price(p, i.sel) * i.qty) + '</strong></li>';
            }).join('') + '</ul><dl><dt>Total quantity</dt><dd>' + SHOP.quantity(c) +
            '</dd>' + SHOP.billRows(SHOP.bill(APP.total(c), SHOP.coupon())) +
            '</dl><p><a href="{{ route('cart') }}">Edit cart</a></p>';
        return true;
    }
    if (render()) {
        var saved = SHOP.load(KEY) || {};
        Object.keys(saved).forEach(function(k) {
            var n = form.elements[k];
            if (n) {
                if (n.type === 'checkbox') n.checked = true;
                else n.value = saved[k];
            }
        });
        var photos = document.getElementById('photos');
        photos.onchange = function() {
            var files = Array.prototype.slice.call(photos.files);
            var thumbs = document.getElementById('thumbs');
            thumbs.innerHTML = '';
            files.forEach(function(f) {
                var img = document.createElement('img');
                img.src = URL.createObjectURL(f);
                img.alt = f.name;
                thumbs.appendChild(img);
            });
            document.getElementById('photo-note').textContent = files.length ?
                'Photos are not uploaded by this form. After you place your order, send them to us from the next page.' :
                '';
        };
        form.onsubmit = function(e) {
            e.preventDefault();
            var details = {};
            new FormData(form).forEach(function(v, k) {
                if (String(v).trim()) details[k] = String(v).trim();
            });
            /* a time of day means nothing without a day */
            if (!details.day) delete details.slot;
            if (photos.files.length) details.photos = photos.files.length + ' to be attached';
            if (!details.name || !details.address || !details.city) {
                alert('Please fill in your name, address and city.');
                return;
            }
            var items = SHOP.items();
            if (!items.length) {
                render();
                return;
            }
            var order = {
                ref: SHOP.reference(),
                date: new Date().toISOString(),
                details: details,
                sent: false,
                items: items.map(function(i) {
                    var p = APP.byId(i.id);
                    return {
                        id: i.id,
                        name: p.name,
                        options: i.options,
                        qty: i.qty,
                        price: APP.price(p, i.sel),
                        image: p.images[0]
                    };
                })
            };
            order.bill = SHOP.bill(APP.total(items), SHOP.coupon());
            var button = form.querySelector('[type="submit"]');
            button.disabled = true;
            button.textContent = 'Placing order...';
            APP.post('orders', {
                details: details,
                items: order.items,
                bill: order.bill
            }, function(status, body) {
                button.disabled = false;
                button.textContent = 'Place Order Request';
                if (status === 422) {
                    alert(APP.firstError(body) || 'Please check your details and try again.');
                    return;
                }
                if (status === 429) {
                    alert('Too many orders were placed from this device. Please wait a minute and try again.');
                    return;
                }
                /* saved on the server: it has been emailed to us. Otherwise the customer sends it from the next page. */
                if (status === 201 && body && body.reference) {
                    order.ref = body.reference;
                    order.sent = 'website';
                }
                finish(order, details);
            });
        };

        function finish(order, details) {
            if (!SHOP.save('lastOrder', order)) {
                if (order.sent) {
                    alert('Your order ' + order.ref + ' has been received. Our team will contact you with a quotation.');
                } else {
                    alert('Your browser is blocking storage. Please email your order to ' + SITE.email + '.');
                    return;
                }
            }
            SHOP.save(KEY, details);
            APP.write('enquiry', []);
            SHOP.save('coupon', '');
            location.href = 'thank-you';
        }
        window.addEventListener('storage', render);
        window.addEventListener('pageshow', function(e) {
            if (e.persisted) render();
        });
    }
    </script>
</body>

</html>