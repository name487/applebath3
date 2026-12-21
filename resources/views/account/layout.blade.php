{{-- Customer account pages: sign-in forms, and the signed-in dashboard with its side menu. --}}
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') | AVIVO</title>
    <link rel="icon" href="{{ asset('images/brand/avivo-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500;600&family=Marcellus&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/shop.css') }}">
    <link rel="stylesheet" href="{{ asset('css/account.css') }}">
</head>

<body>
    @include('partials.header')
    <main>
        <div class="banner">
            <div class="wrap">
                <h1>@yield('heading')</h1>
                <div class="crumbs"><a href="{{ route('home') }}">Home</a> /
                    @hasSection('plain')
                        @yield('title')
                    @else
                        <a href="{{ route('account.dashboard') }}">My Account</a> / @yield('title')
                    @endif
                </div>
            </div>
        </div>
        <section class="block">
            <div class="wrap">
                @hasSection('plain')
                    <div class="auth-box">
                        @include('account.partials.messages')
                        @yield('content')
                    </div>
                @else
                    <div class="account">
                        <aside class="account-nav">
                            <div class="who">
                                <b>{{ auth('customer')->user()->name }}</b>
                                <small>{{ auth('customer')->user()->email }}</small>
                            </div>
                            <nav aria-label="My account">
                                <a href="{{ route('account.dashboard') }}" @class(['on' => request()->routeIs('account.dashboard')])>Dashboard</a>
                                <a href="{{ route('account.orders.index') }}" @class(['on' => request()->routeIs('account.orders.*')])>My orders</a>
                                <a href="{{ route('account.enquiries.index') }}" @class(['on' => request()->routeIs('account.enquiries.*')])>My enquiries</a>
                                <a href="{{ route('wishlist') }}">Wishlist</a>
                                <a href="{{ route('account.profile.edit') }}" @class(['on' => request()->routeIs('account.profile.*')])>My details</a>
                                <a href="{{ route('account.password.edit') }}" @class(['on' => request()->routeIs('account.password.*')])>Change password</a>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit">Sign out</button>
                                </form>
                            </nav>
                        </aside>
                        <div class="account-main">
                            @unless (auth('customer')->user()->hasVerifiedEmail())
                                <div class="verify-banner">
                                    <span>Please confirm your email address, <b>{{ auth('customer')->user()->email }}</b>, from the link we sent you. Orders you placed before signing up appear here once it is confirmed.</span>
                                    <form method="POST" action="{{ route('verification.send') }}">
                                        @csrf
                                        <button class="btn ghost small" type="submit">Send the link again</button>
                                    </form>
                                </div>
                            @endunless
                            @include('account.partials.messages')
                            @yield('content')
                        </div>
                    </div>
                @endif
            </div>
        </section>
    </main>
    @include('partials.footer')
    <script src="{{ asset('js/config.js') }}"></script>
    @include('partials.catalogue-script')
    <script src="{{ asset('js/app.js') }}"></script>
</body>

</html>
