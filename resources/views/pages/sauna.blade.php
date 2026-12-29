<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sauna | AVIVO</title>
    <meta name="description" content="AVIVO sauna rooms: traditional rock saunas, infrared saunas, Himalayan salt, portable and outdoor saunas, and accessories.">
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
                <h1>Sauna</h1>
                <div class="crumbs"><a href="{{ route('home') }}">Home</a> / Sauna</div>
            </div>
        </div>

        <section class="block">
            <div class="wrap two">
                <div>
                    <img src="{{ asset('images/saunas/traditional-sauna-room.webp') }}" alt="A wooden sauna room in a living space" style="border-radius:10px">
                </div>
                <div>
                    <h2 style="margin-bottom:10px">A sauna for your home</h2>
                    <p>Sauna bathing began in Finland and is now enjoyed around the world. AVIVO sauna rooms bring that warm,
                        relaxing ritual to your home, spa or hotel, from classic rock saunas heated with stones to infrared
                        cabins with a gentler heat.</p>
                    <p>Our saunas come as prefabricated panels finished in pine or spruce, insulated with mineral wool and an
                        aluminium foil moisture barrier, and can be made to your size and finish.</p>
                    <p><a class="btn" href="{{ route('products', ['cat' => 'sauna-rooms']) }}">View all saunas</a></p>
                </div>
            </div>
        </section>

        <section class="block soft">
            <div class="wrap">
                <div class="title">
                    <h2>Traditional or infrared?</h2>
                </div>
                <div class="info-grid cols-2">
                    <article class="info-card">
                        <img src="{{ asset('images/saunas/traditional-sauna-model-1.webp') }}" alt="Traditional sauna room" loading="lazy" style="aspect-ratio:16/10">
                        <div>
                            <h3>Traditional rock sauna</h3>
                            <p>A heater with sauna stones warms the whole room to 80 to 90 °C. Pour water over the stones for a
                                burst of steam. The classic Finnish experience.</p>
                            <p><a href="{{ route('products', ['cat' => 'sauna-rooms', 'sub' => 'traditional']) }}">Traditional saunas ›</a></p>
                        </div>
                    </article>
                    <article class="info-card">
                        <img src="{{ asset('images/saunas/infrared-sauna-cabin.webp') }}" alt="Infrared sauna cabin" loading="lazy" style="aspect-ratio:16/10">
                        <div>
                            <h3>Infrared sauna</h3>
                            <p>Infrared heaters warm your body rather than the air, so the cabin stays at a lower, comfortable
                                temperature. Quick to heat, with colour lights and music.</p>
                            <p><a href="{{ route('products', ['cat' => 'sauna-rooms', 'sub' => 'infrared']) }}">Infrared saunas ›</a></p>
                        </div>
                    </article>
                </div>
                <div class="compare-table">
                    <table>
                        <tr><th></th><th>Traditional rock sauna</th><th>Infrared sauna</th></tr>
                        <tr><th>How it heats</th><td>Heater and hot stones warm the air</td><td>Infrared heaters warm the body</td></tr>
                        <tr><th>Room temperature</th><td>80 to 90 °C</td><td>Lower, gentler heat</td></tr>
                        <tr><th>Steam</th><td>Yes, water on the stones</td><td>No, dry heat</td></tr>
                        <tr><th>Heater power</th><td>4.5 to 7.5 kW</td><td>1.6 to 2.5 kW</td></tr>
                        <tr><th>External roof height</th><td>2100 mm</td><td>1900 mm</td></tr>
                        <tr><th>Best for</th><td>The classic sauna ritual</td><td>Quick sessions, lower running cost</td></tr>
                    </table>
                </div>
            </div>
        </section>

        <section class="block">
            <div class="wrap">
                <div class="title">
                    <h2>More from the sauna range</h2>
                </div>
                <div class="info-grid cols-4">
                    @foreach ([
                        ['salt', 'himalayan-salt-sauna.webp', 'Himalayan salt sauna', 'Walls of authentic Himalayan salt bricks with a warm glow. Made to order.'],
                        ['portable', 'portable-sauna-open.webp', 'Portable sauna', 'A single-seat chamber that saves space and power.'],
                        ['outdoor', 'outdoor-barrel-sauna.webp', 'Outdoor sauna', 'Barrel and hut saunas for your garden or terrace.'],
                        ['sauna-accessories', 'sauna-bucket-and-ladle.webp', 'Accessories', 'Bucket and ladle, sand timer, headrest, backrest and more.'],
                    ] as [$sub, $image, $title, $text])
                        <article @class(['info-card', 'contain' => in_array($sub, ['portable', 'sauna-accessories'], true)])>
                            <a href="{{ route('products', ['cat' => 'sauna-rooms', 'sub' => $sub]) }}"><img src="{{ asset('images/saunas/'.$image) }}" alt="{{ $title }}" loading="lazy"></a>
                            <div>
                                <h3><a href="{{ route('products', ['cat' => 'sauna-rooms', 'sub' => $sub]) }}">{{ $title }}</a></h3>
                                <p>{{ $text }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="block soft">
            <div class="wrap two">
                <div>
                    <h2 style="margin-bottom:10px">Sizes</h2>
                    <p>Our standard sizes. We also make saunas to your requirement.</p>
                    <div class="compare-table" id="sizes"></div>
                    <p class="note-small">Saunas are for relaxation and are not a medical treatment. If you have a health
                        condition, are pregnant or take medication, ask your doctor before using a sauna.</p>
                </div>
                <form id="form" class="box">
@formguard
                    <h2>Sauna enquiry</h2>
                    <div class="field"><label>Your Name *<input name="Name" required></label></div>
                    <div class="field"><label>Phone Number *<input name="Phone" type="tel" required></label></div>
                    <div class="field"><label>City *<input name="City" required></label></div>
                    <div class="field"><label>Type of sauna
                            <select name="Sauna type">
                                <option value="">Not sure yet</option>
                                <option>Traditional rock sauna</option>
                                <option>Infrared sauna</option>
                                <option>Himalayan salt sauna</option>
                                <option>Portable sauna</option>
                                <option>Outdoor sauna</option>
                                <option>Accessories</option>
                            </select></label></div>
                    <div class="field"><label>Room size or number of people<input name="Room size"></label></div>
                    <div class="field"><label>Message<textarea name="Message" rows="3"></textarea></label></div>
                    <button class="btn" type="submit">Send Enquiry</button>
                    <p class="form-note" role="status"></p>
                </form>
            </div>
        </section>
    </main>
    @include('partials.footer')
    @include('partials.catalogue-script')
    <script src="{{ asset('js/app.js') }}"></script>
    <script>
    APP.bindForm(document.getElementById('form'), 'Sauna enquiry');
    /* sizes of every sauna, from the products in the admin panel */
    var esc = APP.esc;
    document.getElementById('sizes').innerHTML = '<table><tr><th>Sauna</th><th>Sizes (mm)</th></tr>' +
        PRODUCTS.filter(function(p) { return p.category === 'sauna-rooms' && p.sub !== 'sauna-accessories'; }).map(function(p) {
            return '<tr><th><a href="' + APP.url(p) + '">' + esc(p.name) + '</a></th><td>' + (p.sizes.length ? p.sizes.map(function(s) {
                return esc(s.mm + (s.label ? ' (' + s.label + ')' : ''));
            }).join('<br>') : 'Made to your requirement') + '</td></tr>';
        }).join('') + '</table>';
    </script>
</body>

</html>
