@extends('account.layout')

@section('title', 'Dashboard')
@section('heading', 'My Account')

@section('content')
    <p class="hello">Hello <b>{{ $customer->name }}</b>. From here you can follow your orders, update your delivery details and change your password.</p>

    <div class="acc-tiles">
        <a class="acc-tile" href="{{ route('account.orders.index') }}"><b>{{ $orderCount }}</b><span>{{ Str::plural('Order', $orderCount) }}</span></a>
        <a class="acc-tile" href="{{ route('account.enquiries.index') }}"><b>{{ $enquiryCount }}</b><span>{{ Str::plural('Enquiry', $enquiryCount) }}</span></a>
        <a class="acc-tile" href="{{ route('wishlist') }}"><b id="tileWish">0</b><span>In wishlist</span></a>
        <a class="acc-tile" href="{{ route('cart') }}"><b id="tileCart">0</b><span>In cart</span></a>
    </div>

    <section class="acc-panel">
        <div class="panel-head">
            <h2>Latest orders</h2>
            @if ($orderCount)<a href="{{ route('account.orders.index') }}">All orders ›</a>@endif
        </div>
        @if ($latestOrders->isEmpty())
            <p class="note">You have not placed an order yet.</p>
            <a class="btn" href="{{ route('products') }}">Browse Products</a>
        @else
            @include('account.orders.table', ['orders' => $latestOrders])
        @endif
    </section>

    <div class="acc-two">
        <section class="acc-panel">
            <div class="panel-head">
                <h2>My details</h2>
                <a href="{{ route('account.profile.edit') }}">Edit ›</a>
            </div>
            <dl class="facts">
                <dt>Name</dt><dd>{{ $customer->name }}</dd>
                <dt>Email</dt><dd>{{ $customer->email }}</dd>
                <dt>Phone</dt><dd>{{ $customer->phone }}</dd>
                @if ($customer->company)<dt>Company</dt><dd>{{ $customer->company }}</dd>@endif
            </dl>
        </section>
        <section class="acc-panel">
            <div class="panel-head">
                <h2>Delivery address</h2>
                <a href="{{ route('account.profile.edit') }}">Edit ›</a>
            </div>
            @if ($customer->address)
                <address>{{ $customer->address }}<br>{{ $customer->city }}@if ($customer->state), {{ $customer->state }}@endif {{ $customer->pin }}</address>
                <p class="note">Checkout is filled in with this address.</p>
            @else
                <p class="note">Add your address and checkout will be filled in for you.</p>
                <a class="btn ghost small" href="{{ route('account.profile.edit') }}">Add Address</a>
            @endif
        </section>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            ['wish', 'cart'].forEach(function(name) {
                var badge = document.getElementById(name + 'Count'),
                    tile = document.getElementById('tile' + name.charAt(0).toUpperCase() + name.slice(1));
                if (badge && tile) tile.textContent = badge.textContent;
            });
        });
    </script>
@endsection
