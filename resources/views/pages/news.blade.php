<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>News | AVIVO</title>
    <meta name="description" content="Company news and announcements.">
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
                <h1>News</h1>
                <div class="crumbs"><a href="{{ route('home') }}">Home</a> / News</div>
            </div>
        </div>
        <section class="block">
            <div class="wrap">
                <div class="info-grid">
                    <article class="info-card">
                        <img src="{{ asset('images/banners/chill.webp') }}" alt="Sample News 1" loading="lazy">
                        <div>
                            <h3>Sample News 1</h3>
                            <p>Add a short news item about the company or a new product.</p>
                        </div>
                    </article>
                    <article class="info-card">
                        <img src="{{ asset('images/banners/star.webp') }}" alt="Sample News 2" loading="lazy">
                        <div>
                            <h3>Sample News 2</h3>
                            <p>Add a short news item about an exhibition or event.</p>
                        </div>
                    </article>
                    <article class="info-card">
                        <img src="{{ asset('images/banners/sauna.webp') }}" alt="Sample News 3" loading="lazy">
                        <div>
                            <h3>Sample News 3</h3>
                            <p>Add a short news item about an offer or announcement.</p>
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