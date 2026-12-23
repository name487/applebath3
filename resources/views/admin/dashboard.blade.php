@extends('admin.layout')

@section('title', 'Dashboard')

@section('content')
    <div class="top">
        <div>
            <h1>Good {{ now(config('shop.timezone'))->hour < 12 ? 'morning' : (now(config('shop.timezone'))->hour < 17 ? 'afternoon' : 'evening') }}, {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}</h1>
            <div class="muted">{{ now(config('shop.timezone'))->format('l, j F Y') }}</div>
        </div>
    </div>

    <div class="stats">
        <a class="stat tone-warn" href="{{ route('admin.orders.index', ['status' => 'new']) }}">
            <span class="stat-icon">@include('admin.partials.icon', ['name' => 'orders'])</span>
            <span><b>{{ $newOrders }}</b><span>New orders</span></span>
        </a>
        <a class="stat tone-ok" href="{{ route('admin.orders.index') }}">
            <span class="stat-icon">@include('admin.partials.icon', ['name' => 'rupee'])</span>
            <span><b>{{ $salesThisMonth ? \App\Support\Money::format($salesThisMonth) : '₹0' }}</b><span>Paid this month</span></span>
        </a>
        <a class="stat tone-info" href="{{ route('admin.orders.index') }}">
            <span class="stat-icon">@include('admin.partials.icon', ['name' => 'calendar'])</span>
            <span><b>{{ $ordersThisMonth }}</b><span>Orders this month</span></span>
        </a>
        <a class="stat tone-accent" href="{{ route('admin.enquiries.index', ['status' => 'new']) }}">
            <span class="stat-icon">@include('admin.partials.icon', ['name' => 'enquiries'])</span>
            <span><b>{{ $newEnquiries }}</b><span>New enquiries</span></span>
        </a>
        <a class="stat tone-bad" href="{{ route('admin.requests.index', ['status' => 'pending']) }}">
            <span class="stat-icon">@include('admin.partials.icon', ['name' => 'returns'])</span>
            <span><b>{{ $openRequests }}</b><span>Returns waiting</span></span>
        </a>
        <a class="stat" href="{{ route('admin.customers.index') }}">
            <span class="stat-icon">@include('admin.partials.icon', ['name' => 'customers'])</span>
            <span><b>{{ $customers }}</b><span>Customer accounts</span></span>
        </a>
    </div>

    <div class="quick">
        <a class="btn" href="{{ route('admin.products.create') }}">@include('admin.partials.icon', ['name' => 'plus']) Add product</a>
        <a class="btn ghost" href="{{ route('admin.banners.create') }}">@include('admin.partials.icon', ['name' => 'banner']) New banner slide</a>
        <a class="btn ghost" href="{{ route('admin.posts.create', 'news') }}">@include('admin.partials.icon', ['name' => 'news']) Post news</a>
        <a class="btn ghost" href="{{ route('admin.coupons.create') }}">@include('admin.partials.icon', ['name' => 'coupons']) New coupon</a>
    </div>

    <div class="grid wide-narrow">
        <section class="card">
            <div class="card-head">
                <h2>Latest orders</h2>
                <a href="{{ route('admin.orders.index') }}">All orders @include('admin.partials.icon', ['name' => 'arrow'])</a>
            </div>
            @include('admin.orders.table', ['orders' => $latestOrders, 'compact' => true])
        </section>
        <section class="card">
            <div class="card-head">
                <h2>Latest enquiries</h2>
                <a href="{{ route('admin.enquiries.index') }}">All enquiries @include('admin.partials.icon', ['name' => 'arrow'])</a>
            </div>
            @include('admin.enquiries.table', ['enquiries' => $latestEnquiries, 'compact' => true])
        </section>
    </div>
@endsection
