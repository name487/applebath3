<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Order Complete | AVIVO</title>
    <meta name="description" content="Your order request.">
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
                <nav class="steps" aria-label="Order progress"><span class="done"><i>1</i>Shopping
                        Cart</span><em>→</em><span class="done"><i>2</i>Checkout</span><em>→</em><span
                        class="on"><i>3</i>Order Complete</span></nav>
                <div class="crumbs"><a href="{{ route('home') }}">Home</a> / Order Complete</div>
            </div>
        </div>
        <section class="block">
            <div class="wrap thanks" id="thanks"></div>
        </section>
    </main>
    @include('partials.footer')
    <script src="{{ asset('js/config.js') }}"></script>
    @include('partials.catalogue-script')
    <script src="{{ asset('js/app.js') }}"></script>
    <script src="{{ asset('js/shop.js') }}"></script>
    <script>
    var box = document.getElementById('thanks'),
        esc = APP.esc,
        order = SHOP.load('lastOrder');
    var LABELS = {
        name: 'Name',
        company: 'Company',
        phone: 'Phone',
        email: 'Email',
        address: 'Address',
        city: 'City',
        state: 'State',
        pin: 'PIN code',
        gstin: 'GSTIN',
        floor: 'Floor',
        lift: 'Lift available',
        install: 'Installation assistance',
        ready_water: 'Water inlet and drain point ready',
        ready_floor: 'Floor tiled and level',
        ready_power: 'Power socket within 1.5 m',
        ready_geyser: 'Geyser of 35 litres or more',
        day: 'Preferred installation day',
        slot: 'Preferred time',
        photos: 'Bathroom photos',
        notes: 'Order notes'
    };

    /* orders placed before GST and coupons were added have no saved bill */
    function orderTotal() {
        return order.bill ? order.bill.total : APP.total(order.items);
    }

    function billText() {
        var b = order.bill;
        if (!b || !b.subtotal) return '\nTotal: ' + APP.money(orderTotal());
        return '\nSubtotal: ' + APP.money(b.subtotal) +
            (b.discount ? '\nCoupon ' + b.code + ': - ' + APP.money(b.discount) : '') +
            '\n' + (b.included ? 'Includes GST ' : 'GST ') + b.rate + '%: ' + APP.money(b.gst) +
            '\nTotal: ' + APP.money(b.total);
    }

    function text() {
        return 'Order request ' + order.ref + '\n\n' + order.items.map(function(i, k) {
                return (k + 1) + '. ' + i.name + (i.options ? ' (' + i.options + ')' : '') + ' x ' + i.qty + (i
                    .price ?
                    ' = ' + APP.money(i.price * i.qty) : '');
            }).join('\n') +
            billText() +
            '\n\n' + Object.keys(LABELS).filter(function(k) {
                return order.details[k];
            }).map(function(k) {
                return LABELS[k] + ': ' + order.details[k];
            }).join('\n');
    }

    function render() {
        if (!order || !order.items || !order.details) {
            box.innerHTML = SHOP.empty('There is no recent order to show.');
            return;
        }
        var first = order.details.name.split(' ')[0],
            received = order.sent === 'website';
        var sendButtons = (SITE.whatsapp ?
                '<button type="button" class="gold" data-send="whatsapp">' + (received ? 'Send Photos on WhatsApp' :
                    'Send on WhatsApp') + '</button>' : '') +
            '<button type="button" class="gold" data-send="email">' + (received ? 'Send Photos by Email' :
                'Send by Email') + '</button>';
        var payment = order.payment || {};
        var message = received && payment.paid ?
            'We have received your payment and your order. Our team will call you to arrange delivery and installation.' :
            received && payment.method === 'cod' && orderTotal() > 0 ?
            'We have received your order. You will pay ' + APP.money(orderTotal()) + ' on delivery. Our team will call you to confirm it.' :
            received ?
            'We have received your order request. Our team will contact you with a quotation.' :
            order.sent ? 'Press send in your ' + (order.sent === 'whatsapp' ? 'WhatsApp' : 'email app') +
            ' if you have not already. Once we receive your request, our team will contact you with a quotation.' :
            'Your order request is ready but <b>has not been sent yet</b>. Send it to us using a button below.';
        box.innerHTML = '<div class="done-box' + (order.sent ? ' sent' : '') + '"><div class="tick">' + (order.sent ?
                '✓' : '!') + '</div>' +
            '<h1>' + (order.sent ? 'Thank you, ' + esc(first) + '!' : 'One last step, ' + esc(first)) + '</h1>' +
            '<p>' + message + '</p>' + (order.details.photos ?
                '<p><b>' + (received ? 'Send us your bathroom photos' : 'Attach your bathroom photos') +
                '</b> ' + (received ? 'using a button below, quoting reference ' + esc(order.ref) + '.' :
                    'to the message before you send it.') + '</p>' : '') +
            '<div class="send">' + (!received || order.details.photos ? sendButtons : '') +
            '<button type="button" class="btn ghost" id="copy">Copy Order Details</button><button type="button" class="btn ghost" id="print">Print</button></div>' +
            '<p class="hint">' + (received ? 'Questions about your order? Write to' : 'If nothing opens, copy the details and email them to') +
            ' <a href="mailto:' + SITE.email + '">' + SITE.email + '</a>.</p></div>' +
            '<ul class="order-facts"><li>Reference<b>' + esc(order.ref) + '</b></li><li>Date<b>' + new Date(order.date)
            .toLocaleDateString('en-IN', {
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            }) + '</b></li><li>Email<b>' + esc(order.details.email) + '</b></li><li>Total<b>' + APP.money(
        orderTotal()) + '</b></li>' + (payment.method ? '<li>Payment<b>' + (payment.paid ? 'Paid online' :
            'Cash on delivery') + '</b></li>' : '') + '</ul>' +
            '<div class="two"><div><h2>Order Details</h2><ul class="summary-list">' + order.items.map(function(i) {
                return '<li><img src="' + esc(i.image) + '" alt=""><div><a href="{{ route('product') }}?id=' +
                    encodeURIComponent(i
                        .id) + '">' + esc(i.name) + '</a> <b>× ' + (+i.qty) + '</b><small>' + esc(i.options) +
                    '</small></div><strong class="line-price">' + APP.money((i.price != null ? i.price : APP.price(
                        APP
                        .byId(i.id) || {})) * i.qty) + '</strong></li>';
            }).join('') + '</ul>' + (order.bill ? '<div class="totals"><dl>' + SHOP.billRows(order.bill, order.details.state) +
                '</dl></div>' : '') +
            '</div><div><h2>Customer Details</h2><table>' + Object.keys(LABELS).filter(function(k) {
                return order.details[k];
            }).map(function(k) {
                return '<tr><th>' + LABELS[k] + '</th><td>' + esc(order.details[k]) + '</td></tr>';
            }).join('') + '</table></div></div>' +
            '<div class="center"><a class="btn" href="{{ route('products') }}">Continue Shopping</a></div>';
    }
    box.onclick = function(e) {
        var t = e.target.closest('button');
        if (!t) return;
        if (t.id === 'print') window.print();
        if (t.id === 'copy') {
            var done = function() {
                    t.textContent = 'Copied';
                },
                manual = function() {
                    prompt('Copy your order details:', text());
                };
            if (navigator.clipboard) navigator.clipboard.writeText(text()).then(done, manual);
            else manual();
        }
        if (t.dataset.send) {
            var way = t.dataset.send,
                subject = 'Order request ' + order.ref;
            if (way === 'whatsapp') window.open('https://wa.me/' + SITE.whatsapp + '?text=' + encodeURIComponent(
                text()), '_blank', 'noopener');
            else location.href = 'mailto:' + SITE.email + '?subject=' + encodeURIComponent(subject) + '&body=' +
                encodeURIComponent(text());
            if (order.sent !== 'website') order.sent = way;
            SHOP.save('lastOrder', order);
            render();
        }
    };
    render();
    </script>
</body>

</html>