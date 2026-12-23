<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') | AVIVO Admin</title>
    <link rel="icon" href="{{ asset('images/brand/avivo-icon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>

<body>
    <div class="shell">
        <aside class="side">
            <a class="brand" href="{{ route('admin.dashboard') }}">AVIVO <small>Admin panel</small></a>
            <nav aria-label="Admin">
                <a href="{{ route('admin.dashboard') }}" @class(['on' => request()->routeIs('admin.dashboard')])>Dashboard</a>
                <div class="group">Sales</div>
                <a href="{{ route('admin.orders.index') }}" @class(['on' => request()->routeIs('admin.orders.*')])>Orders
                    @if ($newOrders)<span class="count" title="New orders">{{ $newOrders }}</span>@endif</a>
                <a href="{{ route('admin.enquiries.index') }}" @class(['on' => request()->routeIs('admin.enquiries.*')])>Enquiries
                    @if ($newEnquiries)<span class="count" title="New enquiries">{{ $newEnquiries }}</span>@endif</a>
                <a href="{{ route('admin.requests.index') }}" @class(['on' => request()->routeIs('admin.requests.*')]) title="Returns &amp; cancellations">Returns
                    @if ($openRequests)<span class="count" title="Waiting for an answer">{{ $openRequests }}</span>@endif</a>
                <a href="{{ route('admin.customers.index') }}" @class(['on' => request()->routeIs('admin.customers.*')])>Customers</a>
                <div class="group">Catalogue</div>
                <a href="{{ route('admin.products.index') }}" @class(['on' => request()->routeIs('admin.products.*')])>Products</a>
                <a href="{{ route('admin.categories.index') }}" @class(['on' => request()->routeIs('admin.categories.*', 'admin.subcategories.*')])>Categories</a>
                <a href="{{ route('admin.coupons.index') }}" @class(['on' => request()->routeIs('admin.coupons.*')])>Coupons</a>
                <div class="group">Website</div>
                <a href="{{ route('admin.banners.index') }}" @class(['on' => request()->routeIs('admin.banners.*')])>Home banner</a>
                <a href="{{ route('admin.posts.index', 'projects') }}" @class(['on' => request()->routeIs('admin.posts.*') && request()->route('type') === 'projects'])>Projects</a>
                <a href="{{ route('admin.posts.index', 'news') }}" @class(['on' => request()->routeIs('admin.posts.*') && request()->route('type') === 'news'])>News</a>
                <a href="{{ route('admin.certificates.index') }}" @class(['on' => request()->routeIs('admin.certificates.*')])>Certificates</a>
                <div class="group">Setup</div>
                <a href="{{ route('admin.settings.edit') }}" @class(['on' => request()->routeIs('admin.settings.*')])>Settings</a>
                <a href="{{ route('admin.users.index') }}" @class(['on' => request()->routeIs('admin.users.*')])>Staff</a>
                <a href="{{ route('admin.account.edit') }}" @class(['on' => request()->routeIs('admin.account.*')])>My account</a>
                <a href="{{ route('home') }}" target="_blank" rel="noopener">View website ↗</a>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit">Sign out</button>
                </form>
            </nav>
        </aside>
        <main>
            @if (session('status'))
                <div class="flash" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="errors" role="alert">
                    <b>Please fix the following:</b>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</body>

</html>
