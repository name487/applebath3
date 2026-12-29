<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') | AVIVO Admin</title>
    <link rel="icon" href="{{ asset('images/brand/avivo-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>

<body>
    @php
        $menu = [
            ['', [
                ['admin.dashboard', 'Dashboard', 'dashboard', 'admin.dashboard', null],
            ]],
            ['Sales', [
                ['admin.orders.index', 'Orders', 'orders', 'admin.orders.*', $newOrders],
                ['admin.enquiries.index', 'Enquiries', 'enquiries', 'admin.enquiries.*', $newEnquiries],
                ['admin.requests.index', 'Returns', 'returns', 'admin.requests.*', $openRequests],
                ['admin.customers.index', 'Customers', 'customers', 'admin.customers.*', null],
                ['admin.shipping.report', 'Shipping', 'truck', 'admin.shipping.*', null],
            ]],
            ['Catalogue', [
                ['admin.products.index', 'Products', 'products', 'admin.products.*', null],
                ['admin.option-sets.index', 'Option sets', 'options', 'admin.option-sets.*', null],
                ['admin.product-page.edit', 'Product page', 'page', 'admin.product-page.*', null],
                ['admin.categories.index', 'Categories', 'categories', ['admin.categories.*', 'admin.subcategories.*'], null],
                ['admin.coupons.index', 'Coupons', 'coupons', 'admin.coupons.*', null],
            ]],
            ['Website', [
                ['admin.banners.index', 'Home banner', 'banner', 'admin.banners.*', null],
                [['admin.posts.index', 'projects'], 'Projects', 'projects', 'projects', null],
                [['admin.posts.index', 'news'], 'News', 'news', 'news', null],
                ['admin.certificates.index', 'Certificates', 'certificates', 'admin.certificates.*', null],
            ]],
            ['Setup', [
                ['admin.settings.edit', 'Settings', 'settings', 'admin.settings.*', null],
                ['admin.users.index', 'Staff', 'staff', 'admin.users.*', null],
                ['admin.security.index', 'Security', 'shield', 'admin.security.*', $blockedIps],
            ]],
        ];
        $isOn = function ($pattern): bool {
            if (in_array($pattern, ['projects', 'news'], true)) {
                return request()->routeIs('admin.posts.*') && request()->route('type') === $pattern;
            }

            return request()->routeIs(...(array) $pattern);
        };
        $staff = auth()->user();
        $initials = collect(explode(' ', trim($staff->name)))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->join('');
    @endphp

    <div class="shell">
        <aside class="side" id="side">
            <div class="side-head">
                <a class="brand" href="{{ route('admin.dashboard') }}">
                    <img src="{{ asset('images/brand/avivo-icon.png') }}" alt="">
                    <span>AVIVO<small>Admin panel</small></span>
                </a>
                <button class="icon-button side-close" type="button" data-menu-close aria-label="Close menu">@include('admin.partials.icon', ['name' => 'close'])</button>
            </div>
            <nav aria-label="Admin">
                @foreach ($menu as [$group, $links])
                    @if ($group)<div class="group">{{ $group }}</div>@endif
                    @foreach ($links as [$route, $label, $icon, $pattern, $count])
                        <a href="{{ route(...(array) $route) }}" @class(['on' => $isOn($pattern)]) @if ($isOn($pattern)) aria-current="page" @endif>
                            @include('admin.partials.icon', ['name' => $icon])
                            <span>{{ $label }}</span>
                            @if ($count)<span class="count" title="Waiting">{{ $count }}</span>@endif
                        </a>
                    @endforeach
                @endforeach
            </nav>
            <div class="side-foot">
                <a href="{{ route('admin.account.edit') }}" @class(['me', 'on' => request()->routeIs('admin.account.*')])>
                    <span class="avatar">{{ $initials ?: 'A' }}</span>
                    <span class="me-text"><b>{{ $staff->name }}</b><small>{{ $staff->email }}</small></span>
                </a>
            </div>
        </aside>
        <div class="scrim" data-menu-close></div>

        <div class="page">
            <header class="topbar">
                <button class="icon-button menu-button" type="button" data-menu-open aria-label="Open menu" aria-controls="side">@include('admin.partials.icon', ['name' => 'menu'])</button>
                <div class="crumb"><span>Admin</span> / <b>@yield('title')</b></div>
                <div class="topbar-actions">
                    <a class="btn ghost small" href="{{ route('home') }}" target="_blank" rel="noopener">@include('admin.partials.icon', ['name' => 'external']) <span>View website</span></a>
                    <details class="user-menu">
                        <summary aria-label="Account menu"><span class="avatar">{{ $initials ?: 'A' }}</span></summary>
                        <div class="user-menu-panel">
                            <div class="muted small">Signed in as</div>
                            <b>{{ $staff->email }}</b>
                            <a href="{{ route('admin.account.edit') }}">@include('admin.partials.icon', ['name' => 'account']) My account</a>
                            <form method="POST" action="{{ route('admin.logout') }}">
                                @csrf
                                <button type="submit">@include('admin.partials.icon', ['name' => 'logout']) Sign out</button>
                            </form>
                        </div>
                    </details>
                </div>
            </header>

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
    </div>

    <script>
        (function() {
            var body = document.body;
            document.querySelectorAll('[data-menu-open]').forEach(function(b) { b.addEventListener('click', function() { body.classList.add('menu-open'); }); });
            document.querySelectorAll('[data-menu-close]').forEach(function(b) { b.addEventListener('click', function() { body.classList.remove('menu-open'); }); });
            document.addEventListener('keydown', function(e) { if (e.key === 'Escape') body.classList.remove('menu-open'); });
            /* Repeating rows (data-repeater="field name"): "+ Add" copies the last row, empty and numbered
               next; the ✕ button removes a row, or empties it when it is the only one. */
            document.addEventListener('click', function(e) {
                var add = e.target.closest('[data-add-row]'), remove = e.target.closest('[data-remove-row]');
                if (!add && !remove) return;
                var list = (add || remove).closest('[data-repeater]');
                if (!list) return;
                var rows = list.querySelectorAll('[data-row]');
                if (remove) {
                    var row = remove.closest('[data-row]');
                    if (rows.length > 1) row.remove();
                    else row.querySelectorAll('input:not([type=color]):not([type=hidden]), textarea').forEach(function(f) { f.value = ''; });
                    return;
                }
                var base = list.dataset.repeater.replace(/[\[\]]/g, '\\$&'),
                    next = Math.max.apply(null, [-1].concat([].map.call(rows, function(r) {
                        var m = (r.querySelector('[name]') || { name: '' }).name.match(new RegExp('^' + base + '\\[(\\d+)\\]'));
                        return m ? +m[1] : -1;
                    }))) + 1,
                    copy = rows[rows.length - 1].cloneNode(true);
                copy.querySelectorAll('[name]').forEach(function(f) {
                    f.name = f.name.replace(new RegExp('^' + base + '\\[\\d+\\]'), list.dataset.repeater + '[' + next + ']');
                    if (f.type === 'color') f.value = '#cccccc';
                    else if (f.type !== 'hidden' && f.type !== 'checkbox') f.value = '';
                });
                rows[rows.length - 1].after(copy);
                var first = copy.querySelector('input:not([type=color]), textarea');
                if (first) first.focus();
            });
            /* close the account menu when clicking elsewhere */
            document.addEventListener('click', function(e) {
                document.querySelectorAll('details.user-menu[open]').forEach(function(d) { if (!d.contains(e.target)) d.removeAttribute('open'); });
            });
        })();
    </script>
</body>

</html>
