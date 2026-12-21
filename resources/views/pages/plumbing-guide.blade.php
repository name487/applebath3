<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Plumbing Guide | AVIVO</title>
    <meta name="description" content="What to have ready in your bathroom before an AVIVO bathtub is installed.">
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
                <h1>Plumbing Guide</h1>
                <div class="crumbs"><a href="{{ route('home') }}">Home</a> / Plumbing Guide</div>
            </div>
        </div>
        <section class="block">
            <div class="wrap">
                <p>Check these before installation day.</p>
                <h3>Water inlet and drain</h3>
                <p>Have the water inlet and the drain point at the place where the tub will sit.</p>
                <h3>Floor</h3>
                <p>The floor should be tiled and level before installation.</p>
                <h3>Power</h3>
                <p>Whirlpool models need a power socket within 1.5 m.</p>
                <h3>Hot water</h3>
                <p>Use a geyser of 35 litres or more.</p>
                <p>Not sure about your bathroom? <a href="{{ route('contact') }}">Contact our team</a> before you place the order.
                </p>
            </div>
        </section>
    </main>
    @include('partials.footer')
    <script src="{{ asset('js/config.js') }}"></script>
    <script src="{{ asset('js/products-data.js') }}"></script>
    <script src="{{ asset('js/prices.js') }}"></script>
    <script src="{{ asset('js/app.js') }}"></script>
</body>

</html>