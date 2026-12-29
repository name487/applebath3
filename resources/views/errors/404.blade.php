<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Page not found | AVIVO</title>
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
                <h1>Page not found</h1>
                <div class="crumbs"><a href="{{ route('home') }}">Home</a> / 404</div>
            </div>
        </div>
        <section class="block">
            <div class="wrap not-found">
                <p class="not-found-code" aria-hidden="true">404</p>
                <h2>We couldn't find that page</h2>
                <p>The link may be old, or the address may have a typing mistake. Search for a product, or try one of these.</p>
                <form class="not-found-search" action="{{ route('products') }}" method="GET" role="search">
                    <input type="search" name="q" placeholder="Search by name or model, e.g. Cosmo, Alex, Opal" aria-label="Search products">
                    <button class="btn" type="submit">Search</button>
                </form>
                <div class="not-found-links">
                    @if (request()->is('admin', 'admin/*') && auth('web')->check())
                        <a class="btn" href="{{ route('admin.dashboard') }}">Back to the admin panel</a>
                    @endif
                    <a class="btn ghost" href="{{ route('home') }}">Home page</a>
                    <a class="btn ghost" href="{{ route('products') }}">All products</a>
                    <a class="btn ghost" href="{{ route('contact') }}">Contact us</a>
                </div>
            </div>
        </section>
    </main>
    @include('partials.footer')
    @include('partials.catalogue-script')
    <script src="{{ asset('js/app.js') }}"></script>
</body>

</html>
