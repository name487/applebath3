<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Product | AVIVO</title>
    <meta name="description" content="AVIVO product details.">
    <link rel="icon" href="{{ asset('images/brand/avivo-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500;600&family=Marcellus&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/product.css') }}">
</head>

<body class="pdp">
    @include('partials.header')
    <main>
        <div class="wrap" id="view">

            <!-- shown when the product id in the address is unknown -->
            <div class="empty" id="notFound" hidden>
                Product not found.<br>
                <a class="btn" href="{{ route('products') }}">Browse products</a>
            </div>

            <!-- the product: photos on the left, details on the right -->
            <div class="product" id="product" hidden>
                <div class="gallery">
                    <div class="stage" id="stage">
                        <img id="main" alt="">
                        <button class="arrow l" id="gp" aria-label="Previous photo">‹</button>
                        <button class="arrow r" id="gn" aria-label="Next photo">›</button>
                    </div>
                    <div class="thumbs" id="thumbs"></div>
                </div>

                <div class="summary">
                    <div class="pcrumbs">
                        <div><a href="{{ route('home') }}">Home</a> / <a id="crumbCat" href="{{ route('products') }}"></a> / <b
                                id="crumbName"></b></div>
                        <div class="pnav">
                            <a id="navPrev" href="#">‹</a>
                            <a id="navAll" href="{{ route('products') }}"><svg viewBox="0 0 24 24">
                                    <path d="M4 4h7v7H4V4Zm9 0h7v7h-7V4ZM4 13h7v7H4v-7Zm9 0h7v7h-7v-7Z" />
                                </svg></a>
                            <a id="navNext" href="#">›</a>
                        </div>
                    </div>

                    <h1 id="pName"></h1>
                    <strong class="price" id="priceTop"></strong>
                    <p class="dim" id="dim"></p>
                    <p class="note">Contact us for delivery and installation details</p>
                    <p class="desc" id="desc"></p>

                    <form id="options">
                        <fieldset class="opt colors" id="colorBox">
                            <legend>Select Color</legend>
                            <div></div>
                        </fieldset>
                        <fieldset class="opt sizes" id="sizeBox">
                            <legend>Select Size</legend>
                            <div></div>
                        </fieldset>
                        <input type="radio" name="series" id="seriesInput" checked hidden>
                        <fieldset class="opt packs plain" id="packPlain">
                            <legend></legend>
                            <div></div>
                        </fieldset>
                        <fieldset class="opt packs massage" id="packMassage">
                            <legend>Massage / Jetted / Jacuzzi</legend>
                            <div></div>
                        </fieldset>
                    </form>

                    <p class="illus" id="illus" hidden>Option pictures are illustrative. Actual fittings may differ.</p>
                    <strong class="price now" id="price" aria-live="polite" hidden></strong>
                    <div class="chosen" id="chosen"></div>

                    <div class="buy">
                        <div class="stepper">
                            <button type="button" data-step="-1" aria-label="Decrease quantity">-</button>
                            <input id="qty" type="number" min="1" max="999" value="1" aria-label="Quantity">
                            <button type="button" data-step="1" aria-label="Increase quantity">+</button>
                        </div>
                        <button class="gold" id="add" type="button">Add to Cart</button>
                        <span id="reach"></span>
                    </div>

                    <div class="extra-links">
                        <button type="button" id="wishBtn" data-wish=""><span id="wishIcon"></span>Add to
                            wishlist</button>
                        <button type="button" id="ask"></button>
                    </div>

                    <p class="cats">Categories: <a id="catLink" href="{{ route('products') }}"></a><span id="subWrap" hidden>, <a
                                id="subLink" href="{{ route('products') }}"></a></span></p>

                    <div class="share"><span>Share:</span>
                        <a id="shFacebook" target="_blank" rel="noopener" aria-label="Share on Facebook"
                            title="Facebook"><svg viewBox="0 0 24 24">
                                <path d="M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8Z" />
                            </svg></a>
                        <a id="shTwitter" target="_blank" rel="noopener" aria-label="Share on X (Twitter)"
                            title="X (Twitter)"><svg viewBox="0 0 24 24">
                                <path d="M4 4l16 16M20 4 4 20" />
                            </svg></a>
                        <a id="shEmail" target="_blank" rel="noopener" aria-label="Share on Email" title="Email"><svg
                                viewBox="0 0 24 24">
                                <path d="M4 6h16v12H4V6Zm0 1 8 6 8-6" />
                            </svg></a>
                        <a id="shPinterest" target="_blank" rel="noopener" aria-label="Share on Pinterest"
                            title="Pinterest"><svg viewBox="0 0 24 24">
                                <path
                                    d="M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18Zm-3 17 3-11m-1 5c4 2 6-1 5-3.500S10 7 9 9s0 3 0 3" />
                            </svg></a>
                    </div>

                    <!-- the four assurance lines are filled in by the script (warranty or general) -->
                    <div class="assure" id="assure">
                        <div><b></b><span></span></div>
                        <div><b></b><span></span></div>
                        <div><b></b><span></span></div>
                        <div><b></b><span></span></div>
                    </div>
                </div>
            </div>

            <!-- tabs: each button opens the panel with the same data-t -->
            <div class="ptabs" id="ptabs" hidden>
                <button type="button" data-t="desc" class="on">Description</button>
                <button type="button" data-t="info">Additional Information</button>
                <button type="button" data-t="faq">FAQ</button>
                <button type="button" data-t="compare" id="tabCompare" hidden>Comparison</button>
                <button type="button" data-t="care" id="tabCare" hidden>Care</button>
                <button type="button" data-t="warranty">Warranty</button>
            </div>

            <div class="panel on" id="panel-desc">
                <p id="descTab"></p>
                <div id="optionList"></div>
            </div>

            <div class="panel" id="panel-info">
                <table id="infoTable"></table>
            </div>

            <div class="panel" id="panel-faq">
                <details class="faq">
                    <summary>What warranty do I get?</summary>
                    <p id="faqWarranty"></p>
                </details>
                <details class="faq">
                    <summary>Does the price include delivery and installation?</summary>
                    <p>Please contact us for delivery and installation details.</p>
                </details>
                <details class="faq">
                    <summary>Do I pay online?</summary>
                    <p>No payment is taken online. Final prices are confirmed in a written quotation.</p>
                </details>
                <details class="faq">
                    <summary>Can I ask for a custom order?</summary>
                    <p>Yes. Tell us your requirement on the Customize page.</p>
                </details>
            </div>

            <div class="panel" id="panel-compare">
                <div class="compare">
                    <table id="compareTable"></table>
                </div>
            </div>

            <div class="panel" id="panel-care">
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
            </div>

            <div class="panel" id="panel-warranty">
                <ul class="checks" id="warrantyOn">
                    <li>15 years on frame</li>
                    <li>5 years on acrylic body</li>
                    <li>2 years on components (consumables are chargeable)</li>
                </ul>
                <p id="warrantyOff">The warranty for this product is as stated in your quotation or invoice.</p>
                <p><a href="{{ route('warranty') }}">Read the full warranty terms</a></p>
            </div>
        </div>

        <section class="block soft" id="relatedBlock">
            <div class="wrap">
                <div class="title">
                    <h2>Related Products</h2>
                </div>
                <div class="grid" id="related"></div>
            </div>
        </section>

        <button class="side-contact" id="sideContact" type="button">Contact Us</button>

        <div class="lightbox" id="light" role="dialog" aria-label="Image viewer">
            <button class="icon-btn x" id="lx" aria-label="Close">✕</button>
            <button class="arrow l" id="lp" aria-label="Previous">‹</button>
            <img id="limg" alt="">
            <button class="arrow r" id="ln" aria-label="Next">›</button>
        </div>
    </main>
    @include('partials.footer')
    <script src="{{ asset('js/config.js') }}"></script>
    @include('partials.catalogue-script')
    <script src="{{ asset('js/app.js') }}"></script>
    <script>
    /* Variation photos: put files in images/variations named <product>-<box>, e.g. rio-b.webp or rio-a1.jpg, then add
   them here */
    window.VARIATION_IMAGES = {
        "rio-a": "images/variations/rio-a.jpg",
        "rio-a1": "images/variations/rio-a1.jpg",
        "rio-a2": "images/variations/rio-a2.jpg",
        "rio-a3": "images/variations/rio-a3.jpg",
        "rio-b": "images/variations/rio-b.jpg",
        "rio-c": "images/variations/rio-c.jpg",
        "rio-d": "images/variations/rio-d.jpg",
        "rio-e": "images/variations/rio-e.jpg",
        "rio-f": "images/variations/rio-f.jpg"
    };
    </script>
    <script>
    /* The page layout is written above in HTML. This script finds the product named in the address (?id=...)
   and fills in the names, prices, photos and options. */
    (function() {
        var $ = function(id) {
                return document.getElementById(id);
            },
            esc = APP.esc,
            p = APP.byId(new URLSearchParams(location.search).get('id')),
            view = $('view');

        if (!p) {
            $('notFound').hidden = false;
            $('relatedBlock').hidden = $('sideContact').hidden = true;
            view.querySelectorAll('.panel').forEach(function(n) {
                n.hidden = true;
            });
            return;
        }
        $('product').hidden = $('ptabs').hidden = false;
        document.title = p.name + ' | AVIVO';

        /* ---------- facts about this product ---------- */
        var cat = APP.catOf(p.category),
            peers = PRODUCTS.filter(function(x) {
                return x.category === p.category;
            }),
            at = peers.indexOf(p),
            prev = peers[(at - 1 + peers.length) % peers.length],
            next = peers[(at + 1) % peers.length],
            series = p.series.filter(function(s) {
                return PACKAGES[s];
            }),
            colors = COLORS.products[p.id] || COLORS.subs[p.sub] || COLORS.categories[p.category] || [],
            list = [].concat(PRICES[p.id] || []),
            ranged = list.length > 1,
            warranty = (p.category === 'bathtubs' || p.category === 'spas') && p.sub !== 'metal',
            packs = series.length ? PACKAGES[series[0]] : [],
            grouped = packs.length && packs[0][3],
            sizeChoice = p.sizes.length > 1 && !series.length && ranged,
            desc = p.desc || (p.category === 'bathtubs' ?
                'The ' + p.name + ' bathtub from the Apple ' + p.series.map(APP.subName).join(', ') +
                ' range is designed for comfort, relaxation and ' + (series.length ?
                    'hydrotherapy. Build your personalised hydromassage by choosing a series and package.' :
                    'a freestanding look that becomes the centrepiece of your bathroom.') :
                p.category === 'steam-rooms' ? p.name + (p.sub === 'steam-cabins' ?
                    ' steam room by Apple, bringing the steam bath to your bathroom.' :
                    ' shower enclosure by Apple.') :
                p.name + ' by AVIVO.');

        function dim(s) {
            return APP.sizeText(s) + (s.ft ? ' (' + s.ft + ')' : '');
        }

        function sizeName(s, i) {
            return s.label || s.mm || 'Size ' + (i + 1);
        }
        /* photo of one variation, or the main photo when there is none */
        function shot(k) {
            var name = (p.id + '-' + (k[3] || k[0])).toLowerCase().replace(/[^a-z0-9]+/g, '-');
            return VARIATION_IMAGES[name] || p.images[0];
        }

        function choice(group, value, label, extra, on) {
            return '<label class="' + group + '-opt"><input type="radio" name="' + group + '" value="' + esc(
                value) + '"' +
                (on ? ' checked' : '') + '>' + (extra || '') + '<span>' + esc(label) + '</span></label>';
        }

        /* ---------- names, prices, links ---------- */
        $('crumbCat').href = 'products?cat=' + cat.id + (p.sub !== cat.id ? '&sub=' + p.sub : '');
        $('crumbCat').textContent = APP.subName(p.sub);
        $('crumbName').textContent = $('pName').textContent = p.name;
        $('navPrev').href = APP.url(prev);
        $('navPrev').title = 'Previous: ' + prev.name;
        $('navNext').href = APP.url(next);
        $('navNext').title = 'Next: ' + next.name;
        $('navAll').href = 'products?cat=' + cat.id;
        $('navAll').title = 'All ' + cat.name;
        $('priceTop').textContent = ranged ?
            APP.money(Math.min.apply(null, list)) + ' – ' + APP.money(Math.max.apply(null, list)) : APP.money(APP
                .price(p));
        $('priceTop').classList.toggle('gst', APP.addsGst(ranged ? Math.min.apply(null, list) : APP.price(p)));
        $('dim').textContent = !p.sizes.length ? '' : sizeChoice ? dim(p.sizes[0]) :
            p.sizes.map(function(s) {
                return (s.label ? s.label + ': ' : '') + dim(s);
            }).join(' | ');
        $('dim').hidden = !p.sizes.length;
        $('desc').textContent = $('descTab').textContent = desc;
        if (grouped) hydroSplit();

        /* Small top view of a tub showing roughly where each package's jets sit (an approximation) */
        function jetLayout(name, features) {
            var has = function(text) {
                    return features.some(function(f) {
                        return f.indexOf(text) > -1;
                    });
                },
                dots = '';
            if (has('Whirlpool')) [
                [26, 11], [50, 11], [26, 37], [50, 37]
            ].forEach(function(d) {
                dots += '<circle cx="' + d[0] + '" cy="' + d[1] + '" r="2.6" class="jet"/>';
            });
            if (has('Spinal')) [16, 24, 32].forEach(function(y) {
                dots += '<circle cx="12" cy="' + y + '" r="2" class="spine"/>';
            });
            if (has('Air bubble')) [30, 38, 46, 54].forEach(function(x) {
                dots += '<circle cx="' + x + '" cy="24" r="1.2" class="air"/><circle cx="' + (x + 4) + '" cy="28" r="1.2" class="air"/>';
            });
            if (has('lights')) dots += '<circle cx="68" cy="24" r="3.4" class="light"/>';
            return '<svg viewBox="0 0 80 48" role="img" aria-label="' + esc(name) + ' jet layout"><rect x="3" y="3" width="74" height="42" rx="14" class="tub"/>' + dots + '</svg>';
        }

        /* A Series tubs: product photo beside a short guide to the A1-A4 massage packages */
        function hydroSplit() {
            var rows = packs.filter(function(k) {
                return /^A\d$/.test(k[0]);
            });
            var block = document.createElement('div');
            block.className = 'hydro-split';
            block.innerHTML = '<div class="hydro-photo"><img src="' + esc(p.images[0]) + '" alt="' + esc(p.name) + '" loading="lazy"></div>' +
                '<div class="hydro-copy"><small class="hydro-eyebrow">HYDROTHERAPY</small>' +
                '<h3>The A Series. Water that works.</h3>' +
                '<p class="hydro-intro">Add a massage package to the ' + esc(p.name) + ': each one builds on the acrylic tub with jets, controls and light.</p>' +
                rows.map(function(k) {
                    var known = /^A[123]$/.test(k[0]);
                    return '<div class="hydro-row">' + (known ? jetLayout(k[0], k[1]) : '<span class="hydro-blank" aria-hidden="true"></span>') +
                        '<div><b>' + esc(k[0]) + '</b><ul>' + k[1].map(function(f) {
                            return '<li>' + esc(f) + '</li>';
                        }).join('') + '</ul></div></div>';
                }).join('') +
                '<a class="hydro-compare" href="hydrotherapy#compare">Compare all three &rarr;</a></div>';
            $('descTab').hidden = true;
            $('descTab').insertAdjacentElement('afterend', block);
        }
        $('main').alt = p.name;
        $('catLink').href = 'products?cat=' + cat.id;
        $('catLink').textContent = cat.name;
        $('subWrap').hidden = p.sub === cat.id;
        $('subLink').href = 'products?cat=' + cat.id + '&sub=' + p.sub;
        $('subLink').textContent = APP.subName(p.sub);
        $('reach').outerHTML = APP.contactButtons(p);
        $('wishIcon').outerHTML = APP.icon('heart');
        $('wishBtn').dataset.wish = p.id;
        $('wishBtn').classList.toggle('on', APP.read('wishlist').indexOf(p.id) > -1);
        $('ask').innerHTML = SITE.whatsapp ? APP.icon('chat') + 'Ask on WhatsApp' : '';
        $('illus').hidden = !Object.keys(VARIATION_IMAGES).some(function(k) {
            return k.indexOf(p.id + '-') === 0;
        });
        $('price').hidden = !ranged;

        var u = encodeURIComponent(location.href),
            t = encodeURIComponent(p.name + ' - ' + SITE.brand);
        $('shFacebook').href = 'https://www.facebook.com/sharer/sharer.php?u=' + u;
        $('shTwitter').href = 'https://twitter.com/intent/tweet?url=' + u + '&text=' + t;
        $('shEmail').href = 'mailto:?subject=' + t + '&body=' + u;
        $('shPinterest').href = 'https://pinterest.com/pin/create/button/?url=' + u + '&media=' +
            encodeURIComponent(new URL(p.images[0], location.href).href) + '&description=' + t;

        var assure = (warranty ? [
                ['15 Years', 'Frame warranty'],
                ['5 Years', 'Acrylic body warranty'],
                ['2 Years', 'Component warranty']
            ] : [
                ['3 Decades', 'Of bathing solutions'],
                ['Made for India', 'Designed to suit Indian conditions'],
                ['Custom Orders', 'Tell us your requirement']
            ])
            .concat([
                ['Assistance', 'Sales and after-sales support']
            ]);
        $('assure').querySelectorAll('div').forEach(function(d, i) {
            d.querySelector('b').textContent = assure[i][0];
            d.querySelector('span').textContent = assure[i][1];
        });

        /* ---------- option boxes ---------- */
        var form = $('options');
        $('colorBox').hidden = !colors.length;
        $('colorBox').querySelector('div').innerHTML = colors.map(function(c, i) {
            return choice('color', c, c, '<i style="background:' + (COLORS.swatch[c] || '#ccc') + '"></i>',
                !i);
        }).join('');
        $('sizeBox').hidden = !sizeChoice;
        $('sizeBox').querySelector('div').innerHTML = sizeChoice ?
            p.sizes.map(function(s, i) {
                return choice('size', i, sizeName(s, i), '', !i);
            }).join('') : '';
        if (series.length) {
            $('seriesInput').value = series[0];
            $('packPlain').querySelector('legend').innerHTML = grouped ?
                'Options Available :<span>Plain Bathtub</span>' :
                esc(PACK_TITLES[series[0]] || 'Variations Available');
            $('packMassage').hidden = !grouped;
        } else {
            $('seriesInput').remove();
            $('packPlain').hidden = $('packMassage').hidden = true;
        }

        /* ---------- tabs ---------- */
        $('optionList').innerHTML = packs.filter(function(k) {
            return !grouped || !k[3];
        }).map(function(k) {
            return '<h3>' + esc(k[0]) + '</h3><p>' + esc(k[1].join(', ')) + '</p>';
        }).join('');

        var rows = [
            ['Category', cat.name + (p.sub !== cat.id ? ' / ' + APP.subName(p.sub) : '')]
        ];
        p.sizes.forEach(function(s) {
            rows.push([s.label ? 'Size (' + s.label + ')' : 'Size', dim(s) + (s.h ? ' / Height H1 - H2: ' +
                s.h : '')]);
        });
        if (colors.length) rows.push(['Colour', colors.join(', ')]);
        if (series.length) rows.push(['Series', series.map(APP.subName).join(', ')]);
        Object.keys(p.specs).forEach(function(k) {
            if (k !== 'Dimension (mm)') rows.push([k, p.specs[k]]);
        });
        if (packs.length) rows.push(['Options', packs.map(function(k) {
            return k[3] ? 'Plain ' + k[3] : k[0];
        }).join(', ')]);
        $('infoTable').innerHTML = rows.map(function(r) {
            return '<tr><th>' + esc(r[0]) + '</th><td>' + esc(r[1]) + '</td></tr>';
        }).join('');

        $('faqWarranty').textContent = warranty ?
            '15 years on the frame, 5 years on the acrylic body and 2 years on components. Consumables are chargeable.' :
            'The warranty for this product is as stated in your quotation or invoice.';
        $('warrantyOn').hidden = !warranty;
        $('warrantyOff').hidden = warranty;

        /* feature table: the best package first, the plain tub last */
        if (packs.length > 1) {
            var cols = grouped ? packs.filter(function(k) {
                    return k[2] > 0;
                }).reverse().concat([
                    ['Plain', []]
                ]) : packs,
                feats = [];
            cols.forEach(function(k) {
                k[1].forEach(function(f) {
                    if (feats.indexOf(f) < 0) feats.push(f);
                });
            });
            if (grouped) feats.unshift('Acrylic bathtub');
            $('compareTable').innerHTML = '<tr><th>Feature</th>' + cols.map(function(k) {
                    return '<th>' + esc(k[0]) + '</th>';
                }).join('') + '</tr>' +
                feats.map(function(f) {
                    return '<tr><th>' + esc(f) + '</th>' + cols.map(function(k) {
                        return k[1].indexOf(f) > -1 || f === 'Acrylic bathtub' ?
                            '<td class="yes">✓</td>' : '<td>-</td>';
                    }).join('') + '</tr>';
                }).join('');
        }
        $('tabCompare').hidden = packs.length < 2;
        $('tabCare').hidden = p.sub !== 'metal';

        $('ptabs').onclick = function(e) {
            var tab = e.target.closest('button');
            if (!tab) return;
            this.querySelectorAll('button').forEach(function(b) {
                b.classList.toggle('on', b === tab);
            });
            view.querySelectorAll('.panel').forEach(function(n) {
                n.classList.toggle('on', n.id === 'panel-' + tab.dataset.t);
            });
        };

        /* ---------- gallery ---------- */
        var cur = 0,
            main = $('main'),
            stage = $('stage'),
            light = $('light'),
            thumbs = $('thumbs');
        thumbs.innerHTML = p.images.map(function(src, i) {
            return '<button data-i="' + i + '" aria-label="Photo ' + (i + 1) + '"><img src="' + src +
                '" alt="" loading="lazy"></button>';
        }).join('');

        function show(i) {
            cur = (i + p.images.length) % p.images.length;
            main.src = $('limg').src = p.images[cur];
            thumbs.querySelectorAll('button').forEach(function(b, k) {
                b.classList.toggle('on', k === cur);
                if (k === cur) thumbs.scrollLeft = b.offsetLeft - thumbs.offsetLeft - thumbs.clientWidth /
                    2 + 41;
            });
        }
        thumbs.onclick = function(e) {
            var b = e.target.closest('button');
            if (b) show(+b.dataset.i);
        };
        ['gp', 'lp'].forEach(function(k) {
            $(k).onclick = function(e) {
                e.stopPropagation();
                show(cur - 1);
            };
        });
        ['gn', 'ln'].forEach(function(k) {
            $(k).onclick = function(e) {
                e.stopPropagation();
                show(cur + 1);
            };
        });
        if (p.images.length < 2) {
            thumbs.hidden = true;
            ['gp', 'gn', 'lp', 'ln'].forEach(function(k) {
                $(k).hidden = true;
            });
        }
        stage.onmousemove = function(e) {
            if (e.target.closest('button') || !matchMedia('(hover: hover)').matches) {
                main.style.transform = '';
                return;
            }
            var r = stage.getBoundingClientRect();
            main.style.transformOrigin = ((e.clientX - r.left) / r.width) * 100 + '% ' + ((e.clientY - r.top) /
                r.height) * 100 + '%';
            main.style.transform = 'scale(2)';
        };
        stage.onmouseleave = function() {
            main.style.transform = '';
        };
        stage.onclick = function() {
            light.classList.add('open');
        };
        $('lx').onclick = function() {
            light.classList.remove('open');
        };
        light.onclick = function(e) {
            if (e.target === light) light.classList.remove('open');
        };
        document.addEventListener('keydown', function(e) {
            if (e.target.matches('input,select,textarea')) return;
            if (e.key === 'ArrowLeft') show(cur - 1);
            if (e.key === 'ArrowRight') show(cur + 1);
        });
        show(0);

        /* ---------- choosing options, price, quantity ---------- */
        function picked(name) {
            var n = form.querySelector('input[name="' + name + '"]:checked');
            return n ? n.value : null;
        }

        function boxes(want) {
            return PACKAGES[picked('series')].map(function(k, i) {
                if (grouped && !!k[3] !== want) return '';
                return '<label class="series-opt"><input type="radio" name="pack" value="' + i + '"' + (i ?
                        '' : ' checked') +
                    '><img src="' + shot(k) + '" alt=""><span>' + esc(k[3] || k[0]) + '</span></label>';
            }).join('');
        }
        if (series.length) {
            $('packPlain').querySelector('div').innerHTML = boxes(true);
            if (grouped) $('packMassage').querySelector('div').innerHTML = boxes(false);
        }

        function options() {
            var out = [],
                s = picked('series');
            if (picked('color')) out.push(picked('color'));
            if (sizeChoice || p.sizes.length === 1) {
                var i = +picked('size') || 0;
                out.push((p.sizes[i].label ? p.sizes[i].label + ' - ' : '') + dim(p.sizes[i]));
            }
            if (s) out.push(PACKAGES[s][+picked('pack')][0]);
            return out.join(', ');
        }

        function selection() {
            return {
                color: picked('color'),
                size: +picked('size') || 0,
                series: picked('series'),
                pack: +picked('pack') || 0
            };
        }
        var qtyBox = $('qty');

        function qty() {
            return Math.min(999, Math.max(1, parseInt(qtyBox.value, 10) || 1));
        }

        function showPrice() {
            var one = APP.price(p, selection()),
                n = qty();
            if (ranged) {
                $('price').textContent = APP.money(one);
                $('price').classList.toggle('gst', APP.addsGst(one));
            }
            $('chosen').textContent = one && n > 1 ? 'Total for ' + n + ': ' + APP.money(one * n) : '';
        }

        function refresh() {
            if (sizeChoice) $('dim').textContent = dim(p.sizes[+picked('size') || 0]);
            showPrice();
        }
        form.onchange = function(e) {
            refresh();
            if (e.target.name === 'pack') {
                show(0);
                main.src = $('limg').src = shot(PACKAGES[picked('series')][+e.target.value]);
            }
        };
        qtyBox.oninput = showPrice;
        qtyBox.onchange = function() {
            qtyBox.value = qty();
            showPrice();
        };
        view.querySelectorAll('[data-step]').forEach(function(b) {
            b.onclick = function() {
                qtyBox.value = qty() + +b.dataset.step;
                qtyBox.value = qty();
                showPrice();
            };
        });
        refresh();
        $('add').onclick = function() {
            APP.addToCart(p.id, options(), qty(), selection());
        };

        function enquiryText() {
            return 'Please share the price and details for ' + p.name + (options() ? ' (' + options() + ')' : '') +
                ', quantity ' + qty() + '.';
        }
        $('ask').onclick = function() {
            if (SITE.whatsapp) window.open('https://wa.me/' + SITE.whatsapp + '?text=' + encodeURIComponent(
                enquiryText()), '_blank', 'noopener');
            else location.href = 'mailto:' + SITE.email + '?subject=' + encodeURIComponent('Enquiry: ' + p
                .name) + '&body=' + encodeURIComponent(enquiryText());
        };

        /* ---------- Contact Us side tab ---------- */
        $('sideContact').onclick = function() {
            function field(label, name, type) {
                return '<div class="field"><label>' + label + ' *<input name="' + name + '" type="' + type +
                    '" required></label></div>';
            }
            $('modalBody').innerHTML = '<form id="popup"><h2>Contact Us</h2><div class="row2">' +
                field('Full Name', 'Name', 'text') + field('Phone Number', 'Phone', 'tel') +
                field('Email', 'Email', 'email') + field('City', 'City', 'text') +
                '</div><div class="field"><label>Remark<textarea name="Remark" rows="3"></textarea></label></div><button class="gold" type="submit">Send</button><p class="form-note" role="status"></p></form>';
            APP.bindForm($('popup'), 'Enquiry: ' + p.name, enquiryText);
            $('modal').classList.add('open');
        };

        /* ---------- related products ---------- */
        var rel = peers.filter(function(x) {
                return x !== p && x.sub === p.sub;
            })
            .concat(peers.filter(function(x) {
                return x !== p && x.sub !== p.sub;
            })).slice(0, 8);
        $('related').innerHTML = rel.map(APP.card).join('');
        $('relatedBlock').hidden = !rel.length;
    })();
    </script>
</body>

</html>