<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Products | AVIVO</title>
    <meta name="description"
        content="Browse Avivo built-in, corner, round and free standing bathtubs and steam generators.">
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
                <h1 id="heading">All Products</h1>
                <div class="crumbs" id="crumbs"></div>
            </div>
        </div>
        <div class="wrap shop listing">
            <aside class="filters">
                <button type="button" class="btn ghost filter-toggle" id="toggle" aria-expanded="false">Filters</button>
                <div id="groups">
                    <fieldset data-tubs>
                        <legend>Shape</legend>
                        <div class="shape-grid">
                            <label class="shape" data-shape="built-in"><input type="checkbox" name="shape"
                                    value="built-in"><span><i class="n"></i><svg viewBox="0 0 60 40" aria-hidden="true">
                                        <rect x="4" y="6" width="52" height="28" rx="5" />
                                        <rect x="10" y="12" width="40" height="16" rx="4" />
                                    </svg>Built-in</span></label>
                            <label class="shape" data-shape="corner"><input type="checkbox" name="shape"
                                    value="corner"><span><i class="n"></i><svg viewBox="0 0 60 40" aria-hidden="true">
                                        <path d="M6 6H54V20Q54 34 40 34H6Z" />
                                        <path d="M12 12H48V20Q48 28 40 28H12Z" />
                                    </svg>Corner</span></label>
                            <label class="shape" data-shape="round"><input type="checkbox" name="shape"
                                    value="round"><span><i class="n"></i><svg viewBox="0 0 60 40" aria-hidden="true">
                                        <circle cx="30" cy="20" r="15" />
                                        <circle cx="30" cy="20" r="9" />
                                    </svg>Round</span></label>
                            <label class="shape" data-shape="free-standing"><input type="checkbox" name="shape"
                                    value="free-standing"><span><i class="n"></i><svg viewBox="0 0 60 40"
                                        aria-hidden="true">
                                        <ellipse cx="30" cy="20" rx="25" ry="14" />
                                        <ellipse cx="30" cy="20" rx="18" ry="8" />
                                    </svg>Free Standing</span></label>
                            <label class="shape" data-shape="metal"><input type="checkbox" name="shape"
                                    value="metal"><span><i class="n"></i><svg viewBox="0 0 60 40" aria-hidden="true">
                                        <ellipse cx="28" cy="22" rx="24" ry="13" />
                                        <ellipse cx="28" cy="22" rx="17" ry="7" />
                                        <path d="M50 6v8M50 6h-5" />
                                    </svg>Metal / Copper</span></label>
                        </div>
                    </fieldset>
                    <fieldset data-tubs>
                        <legend>Show sizes in</legend>
                        <div class="pills units">
                            <label><input type="radio" name="unit" value="ft"><span>Feet</span></label>
                            <label><input type="radio" name="unit" value="in"><span>Inches</span></label>
                            <label><input type="radio" name="unit" value="cm"><span>CM</span></label>
                            <label><input type="radio" name="unit" value="mm"><span>MM</span></label>
                        </div>
                    </fieldset>
                    <fieldset data-tubs>
                        <legend>Length</legend>
                        <div class="pills" id="lenChips"></div>
                    </fieldset>
                    <fieldset data-tubs>
                        <legend>Width</legend>
                        <div class="pills" id="widChips"></div>
                    </fieldset>
                    <fieldset data-tubs>
                        <legend>Hydromassage</legend>
                        <div class="chips">
                            <label><input type="radio" name="hydro" value="plain"><span>Plain soak</span></label>
                            <label><input type="radio" name="hydro" value="A1"><span>A1</span></label>
                            <label><input type="radio" name="hydro" value="A2"><span>A2</span></label>
                            <label><input type="radio" name="hydro" value="A3"><span>A3</span></label>
                        </div>
                    </fieldset>
                    <fieldset>
                        <legend>Starting price</legend>
                        <div class="chips column">
                            <label><input type="radio" name="price" value="0-30000"><span>Under ₹30,000</span></label>
                            <label><input type="radio" name="price" value="30000-60000"><span>₹30,000 to
                                    60,000</span></label>
                            <label><input type="radio" name="price" value="60000-99999999"><span>Above
                                    ₹60,000</span></label>
                        </div>
                    </fieldset>
                    <div class="fitbox" data-tubs>
                        <h3>Not sure of the size?</h3>
                        <p>Enter your bathroom in feet and see only what fits.</p>
                        <a class="btn ghost" href="{{ route('find-your-fit') }}">Find your fit</a>
                    </div>
                </div>
            </aside>
            <div>
                <div class="soon" id="soon" hidden>
                    <h2>Coming soon</h2>
                    <p>We are adding products to this category. Tell us what you need and our team will help.</p>
                    <a class="btn view" href="{{ route('contact') }}">Enquire now</a>
                </div>
                <div id="area">
                    <div class="toolbar">
                        <span><span id="total"></span> · <button type="button" class="link-btn" id="clear">Clear
                                filters</button></span>
                        <div class="sorts" id="sorts">
                            <button type="button" class="on" data-sort="">Catalogue order</button>
                            <button type="button" data-sort="price">Price, low to high</button>
                            <button type="button" data-sort="small">Size, small to large</button>
                        </div>
                    </div>
                    <div class="grid" id="list"></div>
                    <div class="center"><button class="btn ghost" id="load">Load More</button></div>
                    <div class="info" id="info" hidden></div>
                </div>
            </div>
        </div>
    </main>
    @include('partials.footer')
    <script src="{{ asset('js/config.js') }}"></script>
    <script src="{{ asset('js/products-data.js') }}"></script>
    <script src="{{ asset('js/prices.js') }}"></script>
    <script src="{{ asset('js/app.js') }}"></script>
    <script>
    var q = new URLSearchParams(location.search),
        cat = q.get('cat'),
        sub = q.get('sub'),
        tag = q.get('tag'),
        term = (q.get('q') || '').toLowerCase(),
        limit = 24;
    var C = APP.catOf(cat);
    var ABOUT = {
        'bathtubs': 'Acrylic bathtubs reinforced with two or four layers of fibre, with a built-in slope for self draining. Normal scratches can be removed with car rubbing compound.',
        'metal': 'Freestanding copper and brass bathtubs. Copper never rusts and is protected by a lacquer coating; see the Care tab on each product for how to look after it.',
        'massage': 'Bathtubs with an A Series hydromassage package: A1, A2 or A3.',
        'built-in': 'Rectangular bathtubs with great design, smoother shapes and extra depth. Add an A1, A2 or A3 hydrotherapy package.',
        'corner': 'Corner bathtubs from 4 ft to 5 ft. Add an A1, A2 or A3 hydrotherapy package.',
        'round': 'Round bathtubs of 5 ft and 6 ft diameter. Add an A1, A2 or A3 hydrotherapy package.',
        'free-standing': 'Free standing bathtubs: double shell moulded, 100% virgin acrylic, scratch resistant, ergonomic and easy to install.',
        'steam-generators': 'Steam generators with automatic drain, 304 stainless steel inner tank and 3 way safety features.'
    };
    /* a shape in the address just ticks that box, so visitors can add more shapes */
    var isShape = !!(window.SHAPES || {})[sub];
    var base = PRODUCTS.filter(function(p) {
        return (!cat || p.category === cat) && (!sub || isShape || APP.inSub(p, sub) || p.series.indexOf(sub) >
            -1) && (!tag || p
            .tags.indexOf(tag) > -1) && (!term || APP.matches(p, term));
    });
    var title = sub ? APP.subName(sub) : tag ? tag.charAt(0).toUpperCase() + tag.slice(1) + ' Bathtubs' : C ? C.name :
        term ? 'Search: ' + term : 'All Products';
    document.getElementById('heading').textContent = title;
    document.title = title + ' | AVIVO';
    document.getElementById('crumbs').innerHTML = '<a href="{{ route('home') }}">Home</a> / ' + (C && (sub || tag) ?
        '<a href="{{ route('products') }}?cat=' + C.id + '">' + C.name + '</a> / ' : '') + APP.esc(title);

    var sort = '';

    /* sizes are grouped to the nearest half foot for the Length and Width buttons */
    function bucket(mm) {
        return Math.round(mm / 304.8 * 2) / 2;
    }

    function dimsOf(x) {
        return x.mm.match(/\d+/g).map(Number);
    }
    var unit = 'ft';

    function sizeLabel(ft) {
        return unit === 'in' ? Math.round(ft * 12) + ' in' : unit === 'cm' ? Math.round(ft * 30.48) + ' cm' :
            unit === 'mm' ? Math.round(ft * 304.8) + ' mm' : ft + ' ft';
    }

    function sizeLine(x) {
        var n = dimsOf(x);
        if (unit === 'in') return n.map(function(v) {
            return Math.round(v / 25.4 * 10) / 10;
        }).join(' x ') + ' in';
        if (unit === 'cm') return n.map(function(v) {
            return Math.round(v / 10);
        }).join(' x ') + ' cm';
        if (unit === 'mm') return x.mm + ' mm';
        return x.ft || APP.sizeText(x);
    }
    /* Length and Width buttons, and the number on each shape, come from the products being listed */
    var lens = {},
        wids = {},
        count = {};
    base.forEach(function(p) {
        count[p.sub] = (count[p.sub] || 0) + 1;
        p.sizes.forEach(function(x) {
            var n = dimsOf(x);
            lens[bucket(n[0])] = 1;
            wids[bucket(n[1] || n[0])] = 1;
        });
    });

    function chips(id, name, set) {
        document.getElementById(id).innerHTML = Object.keys(set).map(Number).sort(function(a, b) {
            return a - b;
        }).map(function(v) {
            return '<label><input type="checkbox" name="' + name + '" value="' + v + '"><span data-ft="' + v +
                '"></span></label>';
        }).join('');
    }
    chips('lenChips', 'len', lens);
    chips('widChips', 'wid', wids);
    document.querySelectorAll('.shape').forEach(function(n) {
        var c = count[n.dataset.shape] || 0;
        n.hidden = !c;
        n.querySelector('.n').textContent = c;
    });

    function labels() {
        document.querySelectorAll('#groups [data-ft]').forEach(function(n) {
            n.textContent = sizeLabel(+n.dataset.ft);
        });
    }

    function picked(name) {
        return Array.prototype.map.call(document.querySelectorAll('input[name="' + name + '"]:checked'), function(n) {
            return n.value;
        });
    }

    function area(p) {
        var m = p.sizes[0] && p.sizes[0].mm.match(/\d+/g);
        return m ? m[0] * (m[1] || 1) : 0;
    }

    function render() {
        var shapes = picked('shape'),
            hydro = picked('hydro')[0],
            band = picked('price')[0],
            ls = picked('len').map(Number),
            ws = picked('wid').map(Number);
        unit = picked('unit')[0] || 'ft';
        labels();
        var list = base.filter(function(p) {
            if (shapes.length && shapes.indexOf(p.sub) < 0) return false;
            if ((ls.length || ws.length) && !p.sizes.some(function(x) {
                    var n = dimsOf(x);
                    return (!ls.length || ls.indexOf(bucket(n[0])) > -1) && (!ws.length || ws.indexOf(
                        bucket(n[1] || n[0])) > -1);
                })) return false;
            if (hydro && p.category !== 'bathtubs') return false;
            if (hydro && hydro !== 'plain' && !p.series.some(function(x) {
                    return x.indexOf('a-series') === 0;
                })) return false;
            if (band) {
                var r = band.split('-'),
                    v = APP.price(p);
                if (!v || v < +r[0] || v >= +r[1]) return false;
            }
            return true;
        });
        if (sort === 'price') list.sort(function(a, b) {
            return (APP.price(a) || Infinity) - (APP.price(b) || Infinity);
        });
        if (sort === 'small') list.sort(function(a, b) {
            return (area(a) || Infinity) - (area(b) || Infinity);
        });
        var shown = list.slice(0, limit);
        document.getElementById('area').hidden = !base.length;
        document.getElementById('soon').hidden = !!base.length;
        document.getElementById('total').textContent = 'Showing ' + shown.length + ' of ' + base.length + ' designs';
        document.getElementById('list').innerHTML = list.length ? shown.map(APP.card).join('') :
            '<div class="empty">No products match these filters.</div>';
        /* show the size on each card, in the unit chosen */
        document.querySelectorAll('#list .card').forEach(function(card, i) {
            var x = shown[i].sizes[0];
            if (x) card.querySelector('.card-body p').innerHTML = '<span>' + APP.esc(sizeLine(x)) + '</span>';
        });
        document.getElementById('load').hidden = list.length <= limit;
    }

    function reset() {
        document.querySelectorAll('#groups input[type=checkbox], #groups input[type=radio]').forEach(function(n) {
            n.checked = false;
        });
        document.querySelector('input[name="unit"][value="ft"]').checked = true;
    }
    reset();
    if (isShape) document.querySelector('input[name="shape"][value="' + sub + '"]').checked = true;

    /* a category with no products has nothing to filter */
    if (!base.length) {
        document.querySelector('.filters').hidden = true;
        document.querySelector('.listing').style.display = 'block';
    }

    /* shape, length and massage only make sense when bathtubs are listed */
    if (!base.some(function(p) {
            return p.category === 'bathtubs' && p.sub !== 'metal';
        })) document.querySelectorAll('[data-tubs]').forEach(function(n) {
        n.hidden = true;
    });

    document.getElementById('groups').oninput = function(e) {
        limit = 24;
        render();
    };
    document.getElementById('clear').onclick = function() {
        reset();
        limit = 24;
        render();
    };
    document.getElementById('sorts').onclick = function(e) {
        var b = e.target.closest('button');
        if (!b) return;
        sort = b.dataset.sort;
        this.querySelectorAll('button').forEach(function(x) {
            x.classList.toggle('on', x === b);
        });
        render();
    };
    document.getElementById('toggle').onclick = function() {
        this.setAttribute('aria-expanded', document.getElementById('groups').classList.toggle('open'));
    };
    document.getElementById('load').onclick = function() {
        limit += 24;
        render();
    };
    var note = ABOUT[sub] || ABOUT[cat];
    if (note) {
        var i = document.getElementById('info');
        i.hidden = false;
        i.innerHTML = '<h2>About ' + APP.esc(title) + '</h2><p>' + note + '</p>';
    }
    render();
    </script>
</body>

</html>