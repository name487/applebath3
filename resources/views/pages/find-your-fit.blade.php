<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Find Your Fit | AVIVO</title>
    <meta name="description" content="Enter your bathroom size and see which AVIVO bathtubs fit.">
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
                <h1>Find Your Fit</h1>
                <div class="crumbs"><a href="{{ route('home') }}">Home</a> / Find Your Fit</div>
            </div>
        </div>
        <section class="block">
            <div class="wrap two">
                <div class="box">
                    <h2>Tell us your bathroom</h2>
                    <p>Set the room size in feet. We keep 60 cm beside the tub to step out.</p>
                    <label class="slider">Length: <b id="lenOut"></b><input type="range" id="len" min="4" max="12"
                            step="0.5" value="7"></label>
                    <label class="slider">Width: <b id="widOut"></b><input type="range" id="wid" min="3" max="10"
                            step="0.5" value="5"></label>
                    <p id="fitCount" aria-live="polite"></p>
                    <p class="note-small">A guide only. Door, basin and WC positions also matter, so check your site
                        before ordering.</p>
                </div>
                <div class="fitplan"><svg id="plan" role="img"
                        aria-label="Plan of your bathroom with the largest tub that fits"></svg>
                    <p id="best"></p>
                </div>
            </div>
        </section>
        <section class="block soft">
            <div class="wrap">
                <div class="title">
                    <h2>Bathtubs that fit</h2>
                </div>
                <div class="grid" id="fits"></div>
            </div>
        </section>
    </main>
    @include('partials.footer')
    <script src="{{ asset('js/config.js') }}"></script>
    <script src="{{ asset('js/products-data.js') }}"></script>
    <script src="{{ asset('js/prices.js') }}"></script>
    <script src="{{ asset('js/app.js') }}"></script>
    <script>
    (function() {
        var STEP = 600,
            FT = 304.8;
        var len = document.getElementById('len'),
            wid = document.getElementById('wid');
        var tubs = PRODUCTS.filter(function(p) {
            return p.category === 'bathtubs';
        });

        /* first size of the tub that fits the room, as [along the room length, across the room width] in mm */
        function place(p, L, W) {
            for (var i = 0; i < p.sizes.length; i++) {
                var m = p.sizes[i].mm.match(/\d+/g),
                    a = +m[0],
                    b = +m[1];
                if (a <= L && b <= W && (W - b >= STEP || L - a >= STEP)) return [a, b, p.sizes[i]];
                if (b <= L && a <= W && (W - a >= STEP || L - b >= STEP)) return [b, a, p.sizes[i]];
            }
            return null;
        }

        function draw() {
            var lf = +len.value,
                wf = +wid.value,
                L = lf * FT,
                W = wf * FT;
            document.getElementById('lenOut').textContent = lf + ' ft';
            document.getElementById('widOut').textContent = wf + ' ft';
            var fit = tubs.filter(function(p) {
                return place(p, L, W);
            }).sort(function(x, y) {
                var a = place(x, L, W),
                    b = place(y, L, W);
                return b[0] * b[1] - a[0] * a[1];
            });
            document.getElementById('fitCount').innerHTML = '<b>' + (fit.length ? fit.length + (fit.length > 1 ?
                ' bathtubs fit' : ' bathtub fits') : 'No bathtub fits this size with room to step out') + '</b>';
            document.getElementById('fits').innerHTML = fit.map(APP.card).join('');

            var u = 100,
                svg = '<rect class="wall" width="' + lf * u + '" height="' + wf * u + '"/>',
                best = fit[0];
            if (best) {
                var s = place(best, L, W),
                    w = s[0] / FT * u,
                    h = s[1] / FT * u;
                var round = best.sub === 'round',
                    oval = best.sub === 'free-standing';
                var r = round ? Math.min(w, h) / 2 : oval ? h / 2 : 18;
                svg += '<rect class="tub" x="8" y="8" width="' + (w - 8) + '" height="' + (h - 8) + '" rx="' + r +
                    '"/>';
            }
            var plan = document.getElementById('plan');
            plan.setAttribute('viewBox', '-4 -4 ' + (lf * u + 8) + ' ' + (wf * u + 8));
            plan.innerHTML = svg;
            document.getElementById('best').innerHTML = best ? 'Largest that fits: <a href="' + APP.url(best) +
                '"><b>' + APP.esc(best.name) + '</b></a> (' + APP.esc(APP.sizeText(place(best, L, W)[2])) + ')' :
                '';
        }
        len.oninput = wid.oninput = draw;
        draw();
    })();
    </script>
</body>

</html>