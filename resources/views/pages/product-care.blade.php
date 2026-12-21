<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Product Care | AVIVO</title>
    <meta name="description" content="How to clean and maintain Apple bathtubs, spas, steam rooms and sauna products.">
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
                <h1>Product Care</h1>
                <div class="crumbs"><a href="{{ route('home') }}">Home</a> / Product Care</div>
            </div>
        </div>
        <div class="wrap shop">
            <aside class="side">
                <h4>Information</h4><a href="{{ route('warranty') }}">Warranty</a><a href="{{ route('product-care') }}" class="on"
                    aria-current="page">Product Care</a><a href="{{ route('privacy-policy') }}">Privacy Policy</a><a
                    href="{{ route('terms-and-conditions') }}">Terms &amp; Conditions</a>
            </aside>

            <article class="prose">
                <p class="updated">Last updated: 1 December 2026</p>
                <p>Regular, gentle care keeps your product looking good and working well. If your product manual gives
                    different
                    instructions, follow the manual.</p>
                <h2>Acrylic Bathtubs</h2>
                <ul>
                    <li>Rinse and wipe the surface with a soft cloth after use.</li>
                    <li>Clean with a mild liquid detergent and warm water.</li>
                    <li>Do not use abrasive powders, scouring pads, acids, acetone, thinner or other solvents.</li>
                    <li>Keep hot objects, cigarettes, hair dyes and sharp items away from the surface.</li>
                    <li>Do not stand on the tub in shoes or place tools inside it during renovation work.</li>
                </ul>
                <h2>Copper and Brass Bathtubs</h2>
                <h3>Maintenance of copper bathtubs</h3>
                <ul>
                    <li>Copper is naturally corrosion resistant, so copper bathtubs never rust.</li>
                    <li>Each copper bath and brass bath is coated with a lacquer that keeps the finish. Clean it with a
                        non-abrasive, everyday bathroom cleaner and wipe with a soft cloth. The coating is durable and
                        flexible, so it stands up to regular use.</li>
                    <li>Surfaces supplied plated with tin or nickel are not coated, because these metals do not oxidise.
                        They need no special care other than cleaning with a non-abrasive cleaner.</li>
                </ul>
                <h3>Warnings</h3>
                <ul>
                    <li>Use a mild detergent or mild soap only. Degreasers, corrosive cleaners, and ammonia or
                        acid-based cleaners can cause damage that cannot be repaired.</li>
                    <li>Use a soft cloth only. Never use steel wool or brushes, which scratch the surface.</li>
                    <li>Make sure anything you add to the bath water is suitable for a copper bath. For example, never
                        add lemon.</li>
                </ul>
                <h3>Scratches</h3>
                <p>It is not worth trying to repair scratches. Copper scratches easily, and as soon as you repair one
                    another appears. Scratches, dings and dents give a copper bath its own rustic character, and
                    scratches blend into the surface by themselves as copper changes appearance over time.</p>
                <h2>Whirlpool and Air Massage Systems</h2>
                <ul>
                    <li>Fill water above the highest jet before starting the pump.</li>
                    <li>Flush the pipework regularly: fill the tub, add a low-foaming cleaner, run the system for a few
                        minutes,
                        drain and rinse.</li>
                    <li>Use bath oils and foaming products sparingly, or avoid them while the jets are running.</li>
                    <li>Keep jets and suction covers clear of hair and debris. Never run the system with a suction cover
                        missing.</li>
                </ul>
                <h2>Massage Spas and Swim Spas</h2>
                <ul>
                    <li>Test the water often and keep pH and sanitiser levels within the range advised for your spa.
                    </li>
                    <li>Rinse the filter cartridge regularly and replace it when worn. Service sand filters as advised.
                    </li>
                    <li>Drain, clean and refill the spa periodically, depending on how often it is used.</li>
                    <li>Keep the cover on when the spa is not in use.</li>
                </ul>
                <h2>Steam Rooms and Steam Generators</h2>
                <ul>
                    <li>Wipe glass, seats and fittings after each session and leave the door open to dry.</li>
                    <li>Drain the generator after use if it does not have auto drain.</li>
                    <li>Descale the generator periodically, especially where water is hard.</li>
                    <li>Do not block the steam outlet or place objects on it.</li>
                </ul>
                <h2>Sauna Cabins and Heaters</h2>
                <ul>
                    <li>Sit on a towel to protect the wood.</li>
                    <li>Ventilate and dry the cabin after use.</li>
                    <li>Never place towels or clothing on or near the heater.</li>
                    <li>Check sauna stones periodically and replace broken ones.</li>
                    <li>Do not paint or varnish interior wood.</li>
                </ul>
                <h2>Safety</h2>
                <ul>
                    <li>Switch off the power supply before cleaning or servicing any electrical part.</li>
                    <li>Use qualified electricians and plumbers, and keep an access panel for service.</li>
                    <li>Supervise children at all times around water, steam and heat.</li>
                    <li>If you are pregnant, elderly or have a heart condition, blood pressure problem or other medical
                        condition, ask your doctor before using a spa, steam room or sauna.</li>
                </ul>
                <h2>Contact Us</h2>
                <p>For service and maintenance help, write to <a href="mailto:info@applebath.com">info@applebath.com</a>
                    or use
                    our <a href="{{ route('contact') }}">contact form</a>.</p>
                <p><b>Sales Office:</b> Jamuna Vihar, Ground Floor, C.D. Barfiwala Road, Juhu Lane, Andheri (W), Mumbai
                    - 400
                    058</p>
                <p><b>Registered Office:</b> Shop No. 6-7, Green Court, C.D. Barfiwala Road, Juhu Lane, Andheri (W),
                    Mumbai -
                    400 058</p>
            </article>
        </div>
    </main>
    @include('partials.footer')
    <script src="{{ asset('js/config.js') }}"></script>
    <script src="{{ asset('js/products-data.js') }}"></script>
    <script src="{{ asset('js/prices.js') }}"></script>
    <script src="{{ asset('js/app.js') }}"></script>
</body>

</html>