{{-- Common header (top bar, menu, search), included by every page inside <body>. The Products menu and contact details come from the admin panel. --}}
<header id="site-header" data-customer="{{ auth('customer')->id() ?? '0' }}"
    @auth('customer') data-wishlist="{{ json_encode(auth('customer')->user()->wishlistIds()) }}" data-wishlist-url="{{ route('account.wishlist.update') }}" @endauth
    @if (session('signedOut')) data-signed-out="1" @endif>
    <div class="topbar">
        <div class="wrap">
            <div><a href="mailto:{{ $site['email'] }}"><svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M4 6h16v12H4V6Zm0 1 8 6 8-6" />
                    </svg>{{ $site['email'] }}</a></div>
            <div>
                <div id="google_translate_element"></div><span>{{ $site['company'] }}</span><a class="pill"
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
                            @foreach ($catalogueCategories as $category)
                                <li @class(['has-sub' => $category['subs']])><a href="{{ route('products', ['cat' => $category['id']]) }}">{{ $category['name'] }}</a>
                                    @if ($category['subs'])
                                        <ul>
                                            @foreach ($category['subs'] as [$subSlug, $subName])
                                                <li><a href="{{ route('products', ['cat' => $category['id'], 'sub' => $subSlug]) }}">{{ $subName }}</a></li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </li>
                            @endforeach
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
                            <li><a href="{{ route('sauna') }}">Sauna</a></li>
                        </ul>
                    </li>
                    <li><a href="{{ route('contact') }}">Contact Us</a></li>
                </ul>
            </nav>
            <div class="actions">
                <button class="icon-btn" id="searchBtn" aria-label="Search"><svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14Zm9 16-4-4" />
                    </svg></button>
                @auth('customer')
                    <a class="icon-btn account-btn" href="{{ route('account.dashboard') }}" aria-label="My account" title="My account"><svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 8a7 7 0 0 1 14 0" />
                        </svg><span class="account-name">{{ Str::before(auth('customer')->user()->name, ' ') }}</span></a>
                @else
                    <a class="icon-btn account-btn" href="{{ route('login') }}" aria-label="Sign in" title="Sign in or create an account"><svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 8a7 7 0 0 1 14 0" />
                        </svg></a>
                @endauth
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