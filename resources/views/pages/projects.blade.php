<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Projects | AVIVO</title>
    <meta name="description" content="Selected installations and project supplies.">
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
                <h1>Projects</h1>
                <div class="crumbs"><a href="{{ route('home') }}">Home</a> / Projects</div>
            </div>
        </div>
        <section class="block">
            <div class="wrap">
                <div class="info-grid">
                    <article class="info-card">
                        <img src="{{ asset('images/banners/spa.webp') }}" alt="Sample Project: Hotel" loading="lazy">
                        <div>
                            <h3>Sample Project: Hotel</h3>
                            <p>Add the project name, city and the products supplied.</p>
                        </div>
                    </article>
                    <article class="info-card">
                        <img src="{{ asset('images/banners/classic.webp') }}" alt="Sample Project: Residence" loading="lazy">
                        <div>
                            <h3>Sample Project: Residence</h3>
                            <p>Add the project name, city and the products supplied.</p>
                        </div>
                    </article>
                    <article class="info-card">
                        <img src="{{ asset('images/banners/pool.webp') }}" alt="Sample Project: Health Club" loading="lazy">
                        <div>
                            <h3>Sample Project: Health Club</h3>
                            <p>Add the project name, city and the products supplied.</p>
                        </div>
                    </article>
                </div>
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