<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Customize Your Bathtub | AVIVO</title>
    <meta name="description" content="Tell us the size, series and features you want and request a quotation.">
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
                <h1>Customize Your Bathtub</h1>
                <div class="crumbs"><a href="{{ route('home') }}">Home</a> / Customize</div>
            </div>
        </div>
        <section class="block">
            <div class="wrap two">
                <div>
                    <form id="form" class="box">
                        <div class="row2">
                            <div class="field"><label for="n">Your Name *</label><input id="n" name="Name" required>
                            </div>
                            <div class="field"><label for="ph">Phone Number *</label><input id="ph" name="Phone"
                                    type="tel" required></div>
                            <div class="field"><label for="em">Email</label><input id="em" name="Email" type="email">
                            </div>
                            <div class="field"><label for="ct">City *</label><input id="ct" name="City" required></div>
                        </div>
                        <div class="row2">
                            <div class="field"><label for="s1">Bathtub type</label><select id="s1" name="Type">
                                    <option>Built-in</option>
                                    <option>Corner</option>
                                    <option>Round</option>
                                    <option>Free Standing</option>
                                    <option>Not sure</option>
                                </select></div>
                            <div class="field"><label for="s2">Shape</label><select id="s2" name="Shape">
                                    <option>Rectangle</option>
                                    <option>Square</option>
                                    <option>Corner</option>
                                    <option>Round</option>
                                    <option>Oval / Freestanding</option>
                                    <option>Sunken</option>
                                </select></div>
                            <div class="field"><label for="s3">Length x Width (mm or ft)</label><input id="s3"
                                    name="Size">
                            </div>
                            <div class="field"><label for="s4">Package level</label><select id="s4" name="Package">
                                    <option>A1</option>
                                    <option>A2</option>
                                    <option>A3</option>
                                    <option>Plain bathtub</option>
                                    <option>Not sure</option>
                                </select></div>
                        </div>
                        <fieldset class="field" style="border:0">
                            <legend><b>Features you want</b></legend><label
                                style="display:inline-block;margin-right:18px;font-weight:400"><input type="checkbox"
                                    name="Feature" value="Whirlpool" style="width:auto"> Whirlpool</label><label
                                style="display:inline-block;margin-right:18px;font-weight:400"><input type="checkbox"
                                    name="Feature" value="Airpool" style="width:auto"> Airpool</label><label
                                style="display:inline-block;margin-right:18px;font-weight:400"><input type="checkbox"
                                    name="Feature" value="Chromotherapy lights" style="width:auto"> Chromotherapy
                                lights</label><label
                                style="display:inline-block;margin-right:18px;font-weight:400"><input type="checkbox"
                                    name="Feature" value="Waterfall" style="width:auto"> Waterfall</label><label
                                style="display:inline-block;margin-right:18px;font-weight:400"><input type="checkbox"
                                    name="Feature" value="Spinal massage" style="width:auto"> Spinal
                                massage</label><label
                                style="display:inline-block;margin-right:18px;font-weight:400"><input type="checkbox"
                                    name="Feature" value="Foot massage" style="width:auto"> Foot massage</label><label
                                style="display:inline-block;margin-right:18px;font-weight:400"><input type="checkbox"
                                    name="Feature" value="Heater" style="width:auto"> Heater</label><label
                                style="display:inline-block;margin-right:18px;font-weight:400"><input type="checkbox"
                                    name="Feature" value="Ozoniser" style="width:auto"> Ozoniser</label><label
                                style="display:inline-block;margin-right:18px;font-weight:400"><input type="checkbox"
                                    name="Feature" value="FM radio / music" style="width:auto"> FM radio / music</label>
                        </fieldset>
                        <div class="field"><label for="ms">Message</label><textarea id="ms" name="Message"
                                rows="4"></textarea>
                        </div>
                        <button class="btn" type="submit">Request Quotation</button>
                        <p class="form-note" role="status"></p>
                    </form>
                </div>
                <div><img src="{{ asset('images/banners/custom.webp') }}" alt="Custom sunken bathtub" style="border-radius:10px">
                    <h2 style="margin:20px 0 8px">Design Your Own Hydromassage</h2>
                    <p>Select the series, shape, size and massage features. Our team will check what is possible for
                        your space
                        and share a quotation.</p>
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
    APP.bindForm(document.getElementById('form'), 'Custom bathtub request');
    </script>
</body>

</html>