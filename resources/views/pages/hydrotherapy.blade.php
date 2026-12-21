<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hydrotherapy A Series | AVIVO</title>
    <meta name="description" content="Compare the AVIVO A1, A2 and A3 hydromassage packages.">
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
        <h1>Hydrotherapy</h1>
        <div class="crumbs"><a href="{{ route('home') }}">Home</a> / Hydrotherapy</div>
    </div>
</div>
<section class="block">
    <div class="wrap split">
        <div>
            <h2>The A Series</h2>
            <p>Three hydromassage packages, A1, A2 and A3, for AVIVO massage bathtubs.</p>
            <a class="btn" href="#compare">Compare packages</a> <a class="btn ghost" href="{{ route('products') }}?cat=bathtubs">See bathtubs</a>
        </div>
        <img src="{{ asset('images/banners/hydro.webp') }}" alt="Relaxing in water">
    </div>
</section>
<section class="block soft" id="compare">
    <div class="wrap">
        <div class="title"><h2>What is included</h2></div>
        <div class="compare-table" id="table"></div>
    </div>
</section>
<section class="block">
    <div class="wrap">
        <div class="title"><h2>What each therapy does</h2></div>
        <div class="features">
            <div><h3>Whirlpool</h3><p>Water jets that ease the tiredness out of tensed muscles.</p></div>
            <div><h3>Air bubble</h3><p>A gentle, relaxing air bubble massage.</p></div>
            <div><h3>Spinal</h3><p>Positioned jets that work along your back.</p></div>
            <div><h3>Chroma</h3><p>Coloured underwater light to set the mood.</p></div>
        </div>
    </div>
</section>
</main>
@include('partials.footer')
<script src="{{ asset('js/config.js') }}"></script>
<script src="{{ asset('js/products-data.js') }}"></script>
<script src="{{ asset('js/prices.js') }}"></script>
<script src="{{ asset('js/app.js') }}"></script>
<script>
(function () {
    /* read from js/config.js, so this table always matches the product pages */
    var packs = PACKAGES['a-series'].filter(function (k) { return /^A[123]$/.test(k[0]); }), feats = [];
    packs.forEach(function (k) { k[1].forEach(function (f) { if (feats.indexOf(f) < 0) feats.push(f); }); });
    document.getElementById('table').innerHTML = '<table><tr><th>Feature</th>' + packs.map(function (k) { return '<th>' + k[0] + '</th>'; }).join('') + '</tr>' +
        feats.map(function (f) {
            return '<tr><th>' + APP.esc(f) + '</th>' + packs.map(function (k) { return k[1].indexOf(f) > -1 ? '<td class="yes">✓</td>' : '<td>-</td>'; }).join('') + '</tr>';
        }).join('') + '</table>';
})();
</script>
</body>

</html>
