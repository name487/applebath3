<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>For Professionals | AVIVO</title>
    <meta name="description"
        content="AVIVO for architects, hotels and builders: trade accounts, project enquiries and size drawings.">
    <link rel="icon" href="{{ asset('images/brand/avivo-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500;600&family=Marcellus&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>

<body>
    @include('partials.header')
    <main>
        <div class="story-hero">
            <img src="{{ asset('images/story/pro-eviva.jpg') }}" alt="">
            <div class="wrap">
                <div class="crumbs"><a href="{{ route('home') }}">Home</a> / Professionals</div>
                <h1>For architects,<br>hotels and builders</h1>
                <p>Trade prices, size drawings, and one person who answers your calls from first drawing to last
                    installation.</p>
                <p class="pro-buttons"><a class="btn view" href="#trade">Open a trade account</a><a class="btn light"
                        href="#enquiry">Project enquiry</a></p>
            </div>
        </div>
        <section class="block">
            <div class="wrap pro-benefits">
                <div>
                    <h2>Trade pricing</h2>
                    <p>Open a trade account and our sales team will share trade prices with approved architects and
                        designers.</p>
                </div>
                <div>
                    <h2>Size drawings</h2>
                    <p>Catalogue size drawings to download for your plans.</p>
                </div>
                <div>
                    <h2>One project manager</h2>
                    <p>A named contact from specification to handover.</p>
                </div>
                <div>
                    <h2>Bulk and custom</h2>
                    <p>Hotel quantities, custom sizes and colours from our own moulds.</p>
                </div>
            </div>
        </section>
        <section class="block soft">
            <div class="wrap pro-split">
                <div>
                    <h2>Drawings library</h2>
                    <ul class="pro-drawings" id="drawings"></ul>
                </div>
                <div>
                    <form id="enquiry" class="box">
                        <h2>Project enquiry</h2>
                        <div class="pro-fields">
                            <div class="field"><label>Name *<input name="Name" autocomplete="name" required></label>
                            </div>
                            <div class="field"><label>Firm<input name="Firm" autocomplete="organization"></label></div>
                            <div class="field"><label>Mobile *<input name="Mobile" type="tel" autocomplete="tel"
                                        required></label></div>
                            <div class="field"><label>City *<input name="City" required></label></div>
                            <div class="field"><label>Project type<select name="Project type">
                                        <option>Hotel</option>
                                        <option>Resort</option>
                                        <option>Villas</option>
                                        <option>Apartments</option>
                                        <option>Health club</option>
                                        <option>Other</option>
                                    </select></label></div>
                            <div class="field"><label>Number of tubs<select name="Number of tubs">
                                        <option>1 to 5</option>
                                        <option>6 to 11</option>
                                        <option>12 to 25</option>
                                        <option>More than 25</option>
                                    </select></label></div>
                            <div class="field wide"><label>Tell us about the project<textarea name="Message"
                                        rows="3"></textarea></label></div>
                        </div>
                        <button class="btn" type="submit">Send enquiry</button>
                        <p class="form-note" role="status"></p>
                    </form>
                    <form id="trade" class="box">
                        <h2>Open a trade account</h2>
                        <div class="pro-fields">
                            <div class="field"><label>Name *<input name="Name" autocomplete="name" required></label>
                            </div>
                            <div class="field"><label>Firm *<input name="Firm" autocomplete="organization"
                                        required></label></div>
                            <div class="field"><label>Mobile *<input name="Mobile" type="tel" autocomplete="tel"
                                        required></label></div>
                            <div class="field"><label>City *<input name="City" required></label></div>
                        </div>
                        <button class="btn ghost" type="submit">Ask for approval</button>
                        <p class="form-note" role="status"></p>
                    </form>
                </div>
            </div>
        </section>
        <section class="block">
            <div class="wrap">
                <div class="title">
                    <h2>Recent projects</h2>
                </div>
                <div class="pro-projects">
                    <figure>
                        <img src="{{ asset('images/story/pro-omega.jpg') }}" alt="Reference photo for Resort, Lonavala" loading="lazy">
                        <figcaption><b>Resort, Lonavala</b>22 suites · Alex II with A2</figcaption>
                    </figure>
                    <figure>
                        <img src="{{ asset('images/story/pro-relax.jpg') }}" alt="Reference photo for Health club, Pune"
                            loading="lazy">
                        <figcaption><b>Health club, Pune</b>Steam rooms and 4 whirlpools</figcaption>
                    </figure>
                    <figure>
                        <img src="{{ asset('images/story/pro-home-revent.jpg') }}" alt="Reference photo for Villas, Alibaug"
                            loading="lazy">
                        <figcaption><b>Villas, Alibaug</b>6 villas · Revent and Ziva</figcaption>
                    </figure>
                </div>
                <p class="story-note">Project names are examples and photos are for reference only.</p>
            </div>
        </section>
    </main>
    @include('partials.footer')
    <script src="{{ asset('js/config.js') }}"></script>
    <script src="{{ asset('js/products-data.js') }}"></script>
    <script src="{{ asset('js/prices.js') }}"></script>
    <script src="{{ asset('js/app.js') }}"></script>
    <script>
    /* plan outline drawn from the catalogue size; the download is the catalogue size drawing */
    document.getElementById('drawings').innerHTML = PRODUCTS.filter(function(p) {
        return p.drawingCount;
    }).map(function(p) {
        var size = p.sizes[0],
            n = size ? size.mm.match(/\d+/g) : null;
        var round = /round/.test(p.sub),
            corner = /corner/.test(p.sub),
            free = /free/.test(p.sub);
        var h = round || corner ? 100 : n ? Math.round(100 * Math.min(1, n[1] / n[0])) : 50;
        var shape = round ? '<circle cx="50" cy="50" r="47"/><circle cx="50" cy="50" r="39"/>' :
            corner ? '<path d="M3 3H97V40Q97 97 40 97H3Z"/><path d="M10 10H90V41Q90 90 41 90H10Z"/>' :
            '<rect x="2" y="2" width="96" height="' + (h - 4) + '" rx="' + (free ? (h - 4) / 2 : 3) + '"/>' +
            '<rect x="9" y="9" width="82" height="' + (h - 18) + '" rx="' + (free ? (h - 18) / 2 : 10) + '"/>';
        var file = p.images[p.images.length - p.drawingCount];
        return '<li><svg viewBox="0 0 100 ' + h + '" aria-hidden="true">' + shape + '</svg><div><b>' + APP.esc(p
                .name) + '</b>' +
            (size ? '<span>' + APP.esc(size.mm) + ' mm</span>' : '') + '</div>' +
            '<a href="' + APP.esc(file) + '" download aria-label="Download ' + APP.esc(p.name) +
            ' drawing">Download</a></li>';
    }).join('');
    APP.bindForm(document.getElementById('enquiry'), 'Project enquiry');
    APP.bindForm(document.getElementById('trade'), 'Trade account request');
    </script>
</body>

</html>