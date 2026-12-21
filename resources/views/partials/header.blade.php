<!-- Common header (top bar, menu, search). Included by every page inside <body>. Plain HTML: edit it here. -->
<header id="site-header">
    <div class="topbar">
        <div class="wrap">
            <div><a href="mailto:info@applebath.com"><svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M4 6h16v12H4V6Zm0 1 8 6 8-6" />
                    </svg>info@applebath.com</a></div>
            <div>
                <div id="google_translate_element"></div><span>Apple Thermo Sanitation Pvt Ltd</span><a class="pill"
                    href="{{ route('contact') }}">Enquire Now</a>
            </div>
        </div>
    </div>
    <div class="header">
        <div class="wrap">
            <button class="icon-btn burger" id="burger" aria-label="Menu"><svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M4 7h16M4 12h16M4 17h16" />
                </svg></button>
            <a class="logo" href="{{ route('home') }}"><img src="{{ asset('images/brand/avivo-logo.png') }}" alt="AVIVO"></a>
            <nav id="nav">
                <ul>
                    <li><a href="{{ route('home') }}">Home</a></li>
                    <li class="has-drop"><a href="{{ route('products') }}">Products</a>
                        <ul>
                            <li class="has-sub"><a href="{{ route('products') }}?cat=bathtubs">Bathtubs</a>
                                <ul>
                                    <li><a href="{{ route('products') }}?cat=bathtubs&amp;sub=drop-in">Drop-in Acrylic Bathtubs</a>
                                    </li>
                                    <li><a href="{{ route('products') }}?cat=bathtubs&amp;sub=alcove">Built-in (Alcove)
                                            Bathtubs</a></li>
                                    <li><a href="{{ route('products') }}?cat=bathtubs&amp;sub=massage">Massage / Jacuzzi Bathtubs
                                            (A Series)</a></li>
                                    <li><a href="{{ route('products') }}?cat=bathtubs&amp;sub=apron">Free Standing Apron
                                            Bathtubs</a></li>
                                    <li><a href="{{ route('products') }}?cat=bathtubs&amp;sub=clawfoot">Free Standing Clawfoot
                                            Bathtubs</a></li>
                                    <li><a href="{{ route('products') }}?cat=bathtubs&amp;sub=full-loaded">Full-loaded Jacuzzi
                                            Bathtubs</a></li>
                                    <li><a href="{{ route('products') }}?cat=bathtubs&amp;sub=spa">Spa / Outdoor Spa Bathtubs</a>
                                    </li>
                                    <li><a href="{{ route('products') }}?cat=bathtubs&amp;sub=metal">Metal / Copper / SS
                                            Bathtubs</a></li>
                                    <li><a href="{{ route('products') }}?cat=bathtubs&amp;sub=walk-in">Walk-in Bathtubs</a></li>
                                    <li><a href="{{ route('products') }}?cat=bathtubs&amp;sub=accessories">Bathtub Accessories</a>
                                    </li>
                                </ul>
                            </li>
                            <li><a href="{{ route('products') }}?cat=shower-trays">Shower Trays</a>
                            </li>
                            <li><a href="{{ route('products') }}?cat=shower-enclosures">Shower Enclosures / Cabins</a>
                            </li>
                            <li><a href="{{ route('products') }}?cat=steam-generators">Steam Bath Generator</a>
                            </li>
                            <li><a href="{{ route('products') }}?cat=steam-rooms">Steam Rooms / Cabins</a>
                            </li>
                            <li><a href="{{ route('products') }}?cat=sauna-rooms">Sauna Rooms</a>
                            </li>
                        </ul>
                    </li>
                    <li><a href="{{ route('customize') }}">Customize</a></li>
                    <li><a href="{{ route('professionals') }}">Professionals</a></li>
                    <li><a href="{{ route('video-demo') }}">Video Demo</a></li>
                    <li class="has-drop"><a href="{{ route('about') }}">About Us</a>
                        <ul>
                            <li><a href="{{ route('about') }}">Our Company</a></li>
                            <li><a href="{{ route('our-story') }}">Our Story</a></li>
                            <li><a href="{{ route('projects') }}">Projects</a></li>
                            <li><a href="{{ route('certificates') }}">Certificates</a></li>
                            <li><a href="{{ route('news') }}">News</a></li>
                            <li><a href="{{ route('find-your-fit') }}">Find Your Fit</a></li>
                            <li><a href="{{ route('hydrotherapy') }}">Hydrotherapy</a></li>
                            <li><a href="{{ route('steam') }}">Steam</a></li>
                        </ul>
                    </li>
                    <li><a href="{{ route('contact') }}">Contact Us</a></li>
                </ul>
            </nav>
            <div class="actions">
                <button class="icon-btn" id="searchBtn" aria-label="Search"><svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14Zm9 16-4-4" />
                    </svg></button>
                <a class="icon-btn" href="{{ route('wishlist') }}" aria-label="Wishlist"><svg viewBox="0 0 24 24"
                        aria-hidden="true">
                        <path d="M12 20s-8-4.6-8-10.5A4.5 4.5 0 0 1 12 6.6a4.5 4.5 0 0 1 8 2.9C20 15.4 12 20 12 20Z" />
                    </svg><i id="wishCount">0</i></a>
                <a class="icon-btn" href="{{ route('cart') }}" aria-label="Shopping cart"><svg viewBox="0 0 24 24"
                        aria-hidden="true">
                        <path d="M5 8h14l-1 12H6L5 8Zm4 0V6a3 3 0 0 1 6 0v2" />
                    </svg><i id="cartCount">0</i></a>
            </div>
        </div>
    </div>
    <div class="search" id="search">
        <div class="wrap"><input id="q" type="search" placeholder="Search by name or model, e.g. Cosmo, Alex, Opal"
                autocomplete="off">
            <div id="results"></div>
        </div>
    </div>
</header>