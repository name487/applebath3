<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Video Demo | AVIVO</title>
    <meta name="description" content="Ask for a video call demo of an AVIVO bathtub.">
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
                <h1>Video Demo</h1>
                <div class="crumbs"><a href="{{ route('home') }}">Home</a> / Video Demo</div>
            </div>
        </div>
        <section class="block">
            <div class="wrap two">
                <div>
                    <h2>See it in water</h2>
                    <p>Ask for a video call from our showroom to see the tub and its jets, and get your questions
                        answered.</p>
                    <img src="{{ asset('images/banners/spa.webp') }}" alt="Bathtub with water" style="border-radius:10px">
                </div>
                <form id="form" class="box">
                    <div class="field"><label>Your Name *<input name="Name" required></label></div>
                    <div class="field"><label>Phone Number *<input name="Phone" type="tel" required></label></div>
                    <div class="field"><label>Bathtub<select name="Bathtub" id="tub">
                                <option value="">Not sure yet</option>
                            </select></label></div>
                    <div class="field"><label>Best time<select name="Best time">
                                <option>Today</option>
                                <option>Tomorrow morning</option>
                                <option>Tomorrow afternoon</option>
                                <option>This weekend</option>
                            </select></label></div>
                    <button class="btn" type="submit">Request a video demo</button>
                    <p class="form-note" role="status"></p>
                </form>
            </div>
        </section>
    </main>
    @include('partials.footer')
    <script src="{{ asset('js/config.js') }}"></script>
    <script src="{{ asset('js/products-data.js') }}"></script>
    <script src="{{ asset('js/prices.js') }}"></script>
    <script src="{{ asset('js/app.js') }}"></script>
    <script>
    document.getElementById('tub').insertAdjacentHTML('beforeend', PRODUCTS.filter(function(p) {
            return p.category === 'bathtubs';
        })
        .map(function(p) {
            return '<option>' + APP.esc(p.name) + '</option>';
        }).join(''));
    APP.bindForm(document.getElementById('form'), 'Video demo request');
    </script>
</body>

</html>