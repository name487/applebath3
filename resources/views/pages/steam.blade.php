<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Steam | AVIVO</title>
    <meta name="description" content="AVIVO steam generators and steam bath systems.">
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
                <h1>Steam</h1>
                <div class="crumbs"><a href="{{ route('home') }}">Home</a> / Steam</div>
            </div>
        </div>
        <section class="block">
            <div class="wrap two">
                <div>
                    <img src="{{ asset('images/banners/steam.webp') }}" alt="Steam bath" style="border-radius:10px">
                    <h2 style="margin:20px 0 8px">Steam generators</h2>
                    <p>Tell us your room size and we suggest the right generator.</p>
                    <div class="compare-table" id="models"></div>
                    <p><a class="btn" href="{{ route('products') }}?cat=steam-generators">View steam generators</a></p>
                </div>
                <form id="form" class="box">
                    <h2>Steam enquiry</h2>
                    <div class="field"><label>Your Name *<input name="Name" required></label></div>
                    <div class="field"><label>Phone Number *<input name="Phone" type="tel" required></label></div>
                    <div class="field"><label>City *<input name="City" required></label></div>
                    <div class="field"><label>Room size in feet<input name="Room size"></label></div>
                    <div class="field"><label>Message<textarea name="Message" rows="3"></textarea></label></div>
                    <button class="btn" type="submit">Send Enquiry</button>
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
    APP.bindForm(document.getElementById('form'), 'Steam enquiry');
    document.getElementById('models').innerHTML =
        '<table><tr><th>Model</th><th>Room size</th><th>Power supply</th></tr>' +
        PACKAGES['steam-gen'].map(function(k) {
            return '<tr><th>' + k[0] + '</th><td>' + k[1][0] + '</td><td>' + k[1][1] + '</td></tr>';
        }).join('') + '</table>';
    </script>
</body>

</html>