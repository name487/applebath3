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
                @if ($news->isEmpty())
                    <p class="center">News will be posted here soon.</p>
                @else
                    @include('partials.posts', ['posts' => $news])
                @endif
            </div>
        </section>
    </main>
    @include('partials.footer')
    <script src="{{ asset('js/config.js') }}"></script>
    @include('partials.catalogue-script')
    <script src="{{ asset('js/app.js') }}"></script>
</body>

</html>