<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Our Story | AVIVO</title>
    <meta name="description"
        content="Made in Mumbai since 1995: the story of Apple Thermo Sanitation and the AVIVO range.">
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
            <img src="{{ asset('images/story/hero.jpg') }}" alt="A white freestanding bathtub in a warm bathroom">
            <div class="wrap">
                <div class="crumbs"><a href="{{ route('home') }}">Home</a> / Our Story</div>
                <h1>Made in Mumbai<br>since 1995</h1>
                <p>Bathtubs, whirlpools and steam, formed and tested in our own factory.</p>
            </div>
        </div>
        <section class="block">
            <div class="wrap split">
                <img src="{{ asset('images/story/making.jpg') }}" alt="A tub and mixer in warm light">
                <div>
                    <h2>Comfort that does not belong only to hotels</h2>
                    <p>Apple Thermo Sanitation began making baths in Mumbai in 1995, first for hotels and health clubs,
                        then for
                        homes across India.</p>
                    <p>Avivo is our ready to buy range: the same factory and technicians, a price you can see, and
                        installation
                        in your city.</p>
                </div>
            </div>
        </section>
        <section class="block soft">
            <div class="wrap">
                <div class="title">
                    <h2>Our story so far</h2>
                </div>
                <ol class="timeline">
                    <li><b>1995</b>
                        <p>Apple Thermo Sanitation founded in Mumbai</p>
                    </li>
                    <li><b>1998</b>
                        <p>Coral range of bathtubs, whirlpools and steam rooms</p>
                    </li>
                    <li><b>2000s</b>
                        <p>Hotels, health clubs and exports to Africa and Europe</p>
                    </li>
                    <li><b>Avivo</b>
                        <p>A ready to buy range at a fair price</p>
                    </li>
                    <li><b>2027</b>
                        <p>Avivo online, delivered to every city</p>
                    </li>
                </ol>
                <p class="story-note">Years shown are to be confirmed from company records.</p>
            </div>
        </section>
        <section class="block">
            <div class="wrap split">
                <div class="story-mark"><img src="{{ asset('images/brand/avivo-logo.png') }}" alt="The Avivo mark" loading="lazy">
                </div>
                <div>
                    <h2>What our mark means</h2>
                    <dl class="ruled">
                        <div>
                            <dt>The ring</dt>
                            <dd>The rim of a bath seen from above, and the morning sun. Gold for brass fittings and
                                marigolds.</dd>
                        </div>
                        <div>
                            <dt>Two rising peaks</dt>
                            <dd>Two generations, one behind the other: the founder who began the craft and the next who
                                carries it on.</dd>
                        </div>
                        <div>
                            <dt>Breaking out of the ring</dt>
                            <dd>Comfort that does not stay inside five star hotels but rises into every home.</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </section>
        <section class="block soft">
            <div class="wrap">
                <div class="title">
                    <h2>Inside the factory</h2>
                </div>
                <div class="factory">
                    <figure>
                        <img src="{{ asset('images/story/detail-gloss.jpg') }}" alt="Sheet" loading="lazy">
                        <figcaption><b>Sheet</b>Imported virgin acrylic, checked for even thickness</figcaption>
                    </figure>
                    <figure>
                        <img src="{{ asset('images/story/detail-curve.jpg') }}" alt="Form" loading="lazy">
                        <figcaption><b>Form</b>Heated and vacuum formed on our own moulds</figcaption>
                    </figure>
                    <figure>
                        <img src="{{ asset('images/story/detail-frame.jpg') }}" alt="Strengthen" loading="lazy">
                        <figcaption><b>Strengthen</b>Two or four layers of fibre behind every shell</figcaption>
                    </figure>
                    <figure>
                        <img src="{{ asset('images/story/jets.jpg') }}" alt="Test" loading="lazy">
                        <figcaption><b>Test</b>Filled, run and checked for leaks before dispatch</figcaption>
                    </figure>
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