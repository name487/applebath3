<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Terms &amp; Conditions | AVIVO</title>
    <meta name="description"
        content="Terms of use of the website and sale of products by Apple Thermo Sanitation Pvt Ltd.">
    <link rel="icon" href="{{ asset('images/brand/avivo-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500;600&family=Marcellus&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>

<body>
    @include('partials.header')
    <main>
        <div class="banner">
            <div class="wrap">
                <h1>Terms &amp; Conditions</h1>
                <div class="crumbs"><a href="{{ route('home') }}">Home</a> / Terms &amp; Conditions</div>
            </div>
        </div>
        <div class="wrap shop">
            <aside class="side">
                <h4>Information</h4><a href="{{ route('warranty') }}">Warranty</a><a href="{{ route('product-care') }}">Product Care</a><a
                    href="{{ route('privacy-policy') }}">Privacy Policy</a><a href="{{ route('terms-and-conditions') }}" class="on"
                    aria-current="page">Terms &amp; Conditions</a>
            </aside>

            <article class="prose">
                <p class="updated">Last updated: 1 December 2026</p>
                <p>These terms apply to your use of this website, run by Apple Thermo Sanitation Pvt Ltd. By using it,
                    you
                    accept them.</p>
                <h2>Website and Product Information</h2>
                <p>Product images are representative. Colours, sizes, features, accessories and specifications may
                    differ and
                    may change without notice. Please confirm all details in writing before ordering. Items shown in
                    photographs, such as decor, steps or fittings, are not included unless stated in your quotation.</p>
                <h2>Order Requests, Quotations and Orders</h2>
                <p>This website does not take online orders or payments. Adding a product to your cart or placing an
                    order
                    request on the checkout page is a request for a quotation and is not a confirmed order. An order is
                    confirmed when we accept it in writing. Prices, taxes, validity and payment terms are as stated in
                    our
                    written quotation.</p>
                <h2>Customised Products</h2>
                <p>For made-to-order or customised products, please check drawings, sizes, colour and features
                    carefully. Once
                    production has started, changes or cancellation may not be possible and charges may apply.</p>
                <h2>Delivery and Installation</h2>
                <p>Delivery timelines are estimates. Delivery and installation charges and responsibilities are as
                    stated in the
                    quotation. The customer must provide a ready site with suitable access, floor strength, plumbing,
                    drainage,
                    power supply and earthing. Please inspect goods on delivery and report visible damage immediately.
                </p>
                <h2>Cancellation, Returns and Refunds</h2>
                <p>Cancellations, returns and refunds are handled according to the terms in your quotation or order
                    confirmation
                    and applicable law.</p>
                <h2>Warranty</h2>
                <p>Warranty is subject to the conditions on our <a href="{{ route('warranty') }}">Warranty</a> page and your
                    invoice.
                    Correct use is described on our <a href="{{ route('product-care') }}">Product Care</a> page.</p>
                <h2>Intellectual Property</h2>
                <p>Text, images, logos and design on this website belong to Apple Thermo Sanitation Pvt Ltd or are used
                    with
                    permission. Do not copy or reuse them without written consent.</p>
                <h2>Limitation of Liability</h2>
                <p>To the extent permitted by law, we are not liable for indirect or consequential loss arising from use
                    of this
                    website or reliance on its content. Nothing in these terms limits your rights under consumer
                    protection law.
                </p>
                <h2>Governing Law</h2>
                <p>These terms are governed by the laws of India. Courts in Mumbai have jurisdiction.</p>
                <h2>Privacy</h2>
                <p>Our <a href="{{ route('privacy-policy') }}">Privacy Policy</a> explains how information is handled.</p>
                <h2>Contact Us</h2>
                <p>For questions about these terms, write to <a href="mailto:info@applebath.com">info@applebath.com</a>
                    or use
                    our <a href="{{ route('contact') }}">contact form</a>.</p>
                <p><b>Sales Office:</b> Jamuna Vihar, Ground Floor, C.D. Barfiwala Road, Juhu Lane, Andheri (W), Mumbai
                    - 400
                    058</p>
                <p><b>Registered Office:</b> Shop No. 6-7, Green Court, C.D. Barfiwala Road, Juhu Lane, Andheri (W),
                    Mumbai -
                    400 058</p>
            </article>
        </div>
    </main>
    @include('partials.footer')
    <script src="{{ asset('js/config.js') }}"></script>
    <script src="{{ asset('js/products-data.js') }}"></script>
    <script src="{{ asset('js/prices.js') }}"></script>
    <script src="{{ asset('js/app.js') }}"></script>
</body>

</html>