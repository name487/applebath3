<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AVIVO | Acrylic Bathtubs, Whirlpool and Steam | Apple Thermo Sanitation Pvt Ltd</title>
    <meta name="description"
        content="Apple Thermo Sanitation Pvt Ltd, Mumbai: acrylic bathtubs, whirlpool systems, free standing bathtubs and steam generators.">
    <link rel="icon" href="{{ asset('images/brand/avivo-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500;600&family=Marcellus&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>

<body>
    @include('partials.header')
    <main>
        <div class="hero">
            <div class="slide on"><img src="{{ asset('images/banners/hero-1.webp') }}" alt="The Purest Form of Bathing Luxury">
                <div class="wrap"><span>Avivo Bathtubs</span>
                    <h1>The Purest Form of Bathing Luxury</h1>
                    <p>Built-in, corner, round and free standing acrylic bathtubs.</p><a class="btn light"
                        href="{{ route('products') }}?cat=bathtubs">Shop Now</a>
                </div>
            </div>
            <div class="slide"><img src="{{ asset('images/banners/hero-4.webp') }}" alt="Design Your Own Hydromassage" loading="lazy">
                <div class="wrap"><span>A Series Hydrotherapy</span>
                    <h2>Design Your Own Hydromassage</h2>
                    <p>Three packages: A1, A2 and A3.</p><a class="btn light"
                        href="{{ route('products') }}?cat=bathtubs&sub=built-in">Shop Now</a>
                </div>
            </div>
            <div class="slide"><img src="{{ asset('images/banners/hero-3.webp') }}" alt="Rich and Modern" loading="lazy">
                <div class="wrap"><span>Free Standing</span>
                    <h2>Rich and Modern</h2>
                    <p>Quality for perfection, in 100% virgin acrylic.</p><a class="btn light"
                        href="{{ route('products') }}?cat=bathtubs&sub=free-standing">Shop Now</a>
                </div>
            </div>
            <div class="slide"><img src="{{ asset('images/banners/hero-2.webp') }}" alt="Bathtubs for Signature Spaces" loading="lazy">
                <div class="wrap"><span>Corner and Round</span>
                    <h2>Bathtubs for Signature Spaces</h2>
                    <p>From 4 ft corner tubs to 6 ft round tubs.</p><a class="btn light"
                        href="{{ route('products') }}?cat=bathtubs&sub=round">Shop Now</a>
                </div>
            </div>
            <div class="dots" id="dots"></div>
        </div>
        <div class="trust">
            <div><b>3 Decades</b>of bathing solutions</div>
            <div><b>15 Years</b>frame warranty</div>
            <div><b>5 Years</b>acrylic body warranty</div>
            <div><b>2 Years</b>component warranty</div>
        </div>

        <section class="block">
            <div class="wrap split">
                <img src="{{ asset('images/banners/about.webp') }}" alt="Enjoying a relaxing bath" loading="lazy">
                <div>
                    <h2>AVIVO: Acrylic Bathtubs from Mumbai</h2>
                    <p>Apple Thermo was established three decades ago, specialising in manufacturing and designing
                        bathroom
                        products to suit Indian conditions and habits, committed to bringing beautiful bathing
                        experiences which
                        relax both your mind and body.</p>
                    <p>Based in Mumbai, Apple has carved a niche as one of India's promising and dynamic companies for
                        bathroom
                        luxury products: acrylic bathtubs, steam multi-function rooms, shower panels, steam and sauna
                        bath
                        systems, whirlpool bath systems, customised swimming pools and health clubs.</p>
                    <a class="btn" href="{{ route('about') }}">Read More</a>
                </div>
            </div>
        </section>

        <section class="block soft">
            <div class="wrap">
                <div class="title">
                    <h2>Shop by Category</h2>
                </div>
                <div class="tiles">
                    <a class="tile" href="{{ route('products') }}?cat=bathtubs&amp;sub=drop-in">
                        <img src="{{ asset('images/avivo/cosmo.webp') }}" alt="" loading="lazy">
                        <div>
                            <h3>Drop-in Acrylic Bathtubs</h3>
                            2 products
                        </div>
                    </a>
                    <a class="tile" href="{{ route('products') }}?cat=bathtubs&amp;sub=alcove">
                        <img src="{{ asset('images/avivo/rio.webp') }}" alt="" loading="lazy">
                        <div>
                            <h3>Built-in (Alcove) Bathtubs</h3>
                            14 products
                        </div>
                    </a>
                    <a class="tile" href="{{ route('products') }}?cat=bathtubs&amp;sub=massage">
                        <img src="{{ asset('images/avivo/rio.webp') }}" alt="" loading="lazy">
                        <div>
                            <h3>Massage / Jacuzzi Bathtubs (A Series)</h3>
                            16 products
                        </div>
                    </a>
                    <a class="tile" href="{{ route('products') }}?cat=bathtubs&amp;sub=apron">
                        <img src="{{ asset('images/avivo/ziva.webp') }}" alt="" loading="lazy">
                        <div>
                            <h3>Free Standing Apron Bathtubs</h3>
                            7 products
                        </div>
                    </a>
                    <a class="tile" href="{{ route('products') }}?cat=bathtubs&amp;sub=clawfoot">
                        <img src="{{ asset('images/avivo/opal.webp') }}" alt="" loading="lazy">
                        <div>
                            <h3>Free Standing Clawfoot Bathtubs</h3>
                            3 products
                        </div>
                    </a>
                    <a class="tile" href="{{ route('products') }}?cat=bathtubs&amp;sub=full-loaded">
                        <img src="{{ asset('images/categories/full-loaded.jpg') }}" alt="" loading="lazy">
                        <div>
                            <h3>Full-loaded Jacuzzi Bathtubs</h3>
                            Coming soon
                        </div>
                    </a>
                    <a class="tile" href="{{ route('products') }}?cat=bathtubs&amp;sub=spa">
                        <img src="{{ asset('images/categories/spa.jpg') }}" alt="" loading="lazy">
                        <div>
                            <h3>Spa / Outdoor Spa Bathtubs</h3>
                            Coming soon
                        </div>
                    </a>
                    <a class="tile" href="{{ route('products') }}?cat=bathtubs&amp;sub=metal">
                        <img src="{{ asset('images/copper/copper-slipper-plinth.webp') }}" alt="" loading="lazy">
                        <div>
                            <h3>Metal / Copper / SS Bathtubs</h3>
                            28 products
                        </div>
                    </a>
                    <a class="tile" href="{{ route('products') }}?cat=bathtubs&amp;sub=walk-in">
                        <img src="{{ asset('images/categories/walk-in-tub.jpg') }}" alt="" loading="lazy">
                        <div>
                            <h3>Walk-in Bathtubs</h3>
                            Coming soon
                        </div>
                    </a>
                    <a class="tile" href="{{ route('products') }}?cat=bathtubs&amp;sub=accessories">
                        <img src="{{ asset('images/categories/accessories.jpg') }}" alt="" loading="lazy">
                        <div>
                            <h3>Bathtub Accessories</h3>
                            Coming soon
                        </div>
                    </a>
                    <a class="tile" href="{{ route('products') }}?cat=shower-trays">
                        <img src="{{ asset('images/categories/shower-tray.jpg') }}" alt="" loading="lazy">
                        <div>
                            <h3>Shower Trays</h3>
                            Coming soon
                        </div>
                    </a>
                    <a class="tile" href="{{ route('products') }}?cat=shower-enclosures">
                        <img src="{{ asset('images/categories/shower-enclosure.jpg') }}" alt="" loading="lazy">
                        <div>
                            <h3>Shower Enclosures / Cabins</h3>
                            Coming soon
                        </div>
                    </a>
                    <a class="tile" href="{{ route('products') }}?cat=steam-generators">
                        <img src="{{ asset('images/avivo/steam-generator.webp') }}" alt="" loading="lazy">
                        <div>
                            <h3>Steam Bath Generator</h3>
                            1 product
                        </div>
                    </a>
                    <a class="tile" href="{{ route('products') }}?cat=steam-rooms">
                        <img src="{{ asset('images/categories/steam-room.jpg') }}" alt="" loading="lazy">
                        <div>
                            <h3>Steam Rooms / Cabins</h3>
                            Coming soon
                        </div>
                    </a>
                    <a class="tile" href="{{ route('products') }}?cat=sauna-rooms">
                        <img src="{{ asset('images/categories/sauna-room.jpg') }}" alt="" loading="lazy">
                        <div>
                            <h3>Sauna Rooms</h3>
                            Coming soon
                        </div>
                    </a>
                </div>
            </div>
        </section>

        <section class="block">
            <div class="wrap">
                <div class="title">
                    <h2>Featured Products</h2>
                    <p>A selection from our catalogue. Open any product to see its photos, sizes and options.</p>
                </div>
                <div class="tabs" id="tabs"></div>
                <div class="grid" id="featured"></div>
                <div class="center"><a class="btn ghost" id="more" href="{{ route('products') }}">View All Products</a></div>
            </div>
        </section>

        <section class="cta" style="background-image:url('{{ asset('images/banners/custom.webp') }}')">
            <div class="wrap">
                <h2>Customize Your Own Bathtub</h2>
                <p>Choose the size, series and massage features that suit your space.</p><a class="btn light"
                    href="{{ route('customize') }}">Customize Now</a>
            </div>
        </section>

        <section class="block soft">
            <div class="wrap">
                <div class="title">
                    <h2>Hydrotherapy Features</h2>
                </div>
                <div class="features">
                    <div>
                        <h3>Whirlpool Therapy</h3>
                        <p>Water jets that ease the tiredness out of tensed muscles.</p>
                    </div>
                    <div>
                        <h3>Airpool Therapy</h3>
                        <p>A gentle, relaxing air bubble massage.</p>
                    </div>
                    <div>
                        <h3>Thermo Therapy</h3>
                        <p>Warmth that helps body and mind unwind.</p>
                    </div>
                    <div>
                        <h3>Chroma Therapy</h3>
                        <p>Coloured underwater light to set the mood.</p>
                    </div>
                    <div>
                        <h3>Spinal Massage</h3>
                        <p>Positioned jets that work along your back.</p>
                    </div>
                    <div>
                        <h3>Music Therapy</h3>
                        <p>Music to complete a calm bathing experience.</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="block soft">
            <div class="wrap">
                <div class="title">
                    <h2>Certificates</h2>
                </div>
                <div class="info-grid cert-grid">
                    @foreach (range(1, 4) as $certificate)
                        <article class="info-card contain">
                            <a href="{{ asset('images/certificates/iso-9001-certificate.pdf') }}" target="_blank" rel="noopener"
                                title="Open the certificate (PDF)"><img src="{{ asset('images/certificates/iso-9001.jpg') }}"
                                    alt="ISO 9001:2015 Quality Management System" loading="lazy"></a>
                            <div>
                                <h3>ISO 9001:2015 Quality Management System</h3>
                                <p>Certified by Toris Management Pvt. Ltd. Certificate No. 1128Q706826, valid until 27
                                    November 2027. Click the certificate to open the PDF.</p>
                            </div>
                        </article>
                    @endforeach
                </div>
                <div class="center"><a class="btn ghost" href="{{ route('certificates') }}">View All Certificates</a></div>
            </div>
        </section>

        <section class="block">
            <div class="wrap">
                <div class="title">
                    <h2>Our Projects</h2>
                </div>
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
                <div class="center"><a class="btn ghost" href="{{ route('projects') }}">View All Projects</a></div>
            </div>
        </section>

        <section class="block soft">
            <div class="wrap">
                <div class="title">
                    <h2>Latest News</h2>
                </div>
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
                <div class="center"><a class="btn ghost" href="{{ route('news') }}">View All News</a></div>
            </div>
        </section>

        <section class="block">
            <div class="wrap split">
                <div>
                    <h2>For Bulk and Project Orders</h2>
                    <p>Builders, architects, hotels, resorts and health clubs: share your requirement and quantities
                        with our
                        sales team.</p><a class="btn" href="{{ route('contact') }}">Contact Sales</a>
                </div>
                <img src="{{ asset('images/banners/wellness.webp') }}" alt="Relaxing at a spa pool" loading="lazy">
            </div>
        </section>
    </main>
    @include('partials.footer')
    <script src="{{ asset('js/config.js') }}"></script>
    @include('partials.catalogue-script')
    <script src="{{ asset('js/app.js') }}"></script>
    <script>
    var slides = document.querySelectorAll('.slide'),
        dots = document.getElementById('dots'),
        now = 0,
        t;
    slides.forEach(function(_, i) {
        var b = document.createElement('button');
        b.setAttribute('aria-label', 'Slide ' + (i + 1));
        b.onclick = function() {
            show(i);
        };
        dots.appendChild(b);
    });

    function show(i) {
        now = i;
        slides.forEach(function(s, k) {
            s.classList.toggle('on', k === i);
            dots.children[k].classList.toggle('on', k === i);
        });
        clearInterval(t);
        t = setInterval(function() {
            show((now + 1) % slides.length);
        }, 5500);
    }
    show(0);
    var picks = {
        'built-in': ['alex-iii', 'kana', 'relax', 'alex-i'],
        'corner': ['cona', 'corona', 'dyna', 'cirino'],
        'round': ['cosmo', 'omega'],
        'free-standing': ['opal', 'ziva', 'revent', 'eviva']
    };
    var tabs = document.getElementById('tabs');

    function feature(id) {
        document.getElementById('featured').innerHTML = picks[id].map(APP.byId).filter(Boolean).map(APP.card).join('');
        document.getElementById('more').href = 'products?cat=bathtubs&sub=' + id;
        tabs.querySelectorAll('button').forEach(function(b) {
            b.classList.toggle('on', b.dataset.c === id);
        });
    }
    tabs.innerHTML = Object.keys(picks).map(function(k) {
        return '<button data-c="' + k + '">' + APP.subName(k) + '</button>';
    }).join('');
    tabs.onclick = function(e) {
        var b = e.target.closest('button');
        if (b) feature(b.dataset.c);
    };
    feature('built-in');
    </script>
</body>

</html>