<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Privacy Policy | AVIVO</title>
    <meta name="description" content="How Apple Thermo Sanitation Pvt Ltd handles information on this website.">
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
                <h1>Privacy Policy</h1>
                <div class="crumbs"><a href="{{ route('home') }}">Home</a> / Privacy Policy</div>
            </div>
        </div>
        <div class="wrap shop">
            <aside class="side">
                <h4>Information</h4><a href="{{ route('warranty') }}">Warranty</a><a href="{{ route('product-care') }}">Product Care</a><a
                    href="{{ route('privacy-policy') }}" class="on" aria-current="page">Privacy Policy</a><a
                    href="{{ route('terms-and-conditions') }}">Terms &amp; Conditions</a>
            </aside>

            <article class="prose">
                <p class="updated">Last updated: 1 December 2026</p>
                <p>This policy explains how Apple Thermo Sanitation Pvt Ltd ("we", "us") handles information when you
                    use this
                    website.</p>
                <h2>Information You Give Us</h2>
                <p>When you send an enquiry, customisation request or message, you may share your name, phone number,
                    email
                    address, delivery address, company name, GSTIN, message and the products you selected. The website
                    form
                    places these details in an email or WhatsApp message on your device. We receive them only when you
                    press
                    send.</p>
                <h2>Information Stored in Your Browser</h2>
                <p>Your wishlist, cart, checkout details and latest order request are saved in your browser's local
                    storage so
                    they remain when you return. They are not sent to us unless you include them in a message you send.
                    You can
                    remove them by clearing your browser's site data.</p>
                <h2>How We Use Your Information</h2>
                <ul>
                    <li>To reply to your enquiry and prepare quotations</li>
                    <li>To arrange delivery, installation, service and warranty support</li>
                    <li>To keep business, accounting and legal records</li>
                </ul>
                <h2>Sharing</h2>
                <p>We do not sell your personal information. We may share it with dealers, transporters, installers or
                    service
                    partners when needed to serve you, and with authorities when the law requires it.</p>
                <h2>Third-Party Services</h2>
                <p>This website loads fonts from Google Fonts and shows a Google Map on the contact page. Google may
                    receive
                    technical data such as your IP address. If you contact us by email or WhatsApp, those providers' own
                    privacy
                    policies apply. Our web hosting provider may also record standard server logs.</p>
                <h2>Retention and Security</h2>
                <p>We keep enquiry and customer records only as long as needed for the purposes above or as required by
                    law, and
                    take reasonable steps to protect them. No method of sending information over the internet is
                    completely
                    secure.</p>
                <h2>Your Choices</h2>
                <p>You may ask us to show, correct or delete the personal information you have given us, or withdraw
                    your
                    consent to be contacted. We will respond as required by applicable Indian law.</p>
                <h2>Changes to This Policy</h2>
                <p>We may update this policy. The latest version and its date will appear on this page.</p>
                <h2>Contact Us</h2>
                <p>For privacy requests, write to <a href="mailto:info@applebath.com">info@applebath.com</a> or use our
                    <a href="{{ route('contact') }}">contact form</a>.</p>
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