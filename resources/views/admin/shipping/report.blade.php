@extends('admin.layout')

@section('title', 'Shipping')

@section('content')
    <div class="top">
        <h1>Shipping</h1>
    </div>
    @include('admin.shipping.tabs')

    @unless ($ready)
        <p class="flash warn">Shiprocket is not set up yet. Add the API user under <a href="{{ route('admin.shipping.settings') }}">Settings</a>.</p>
    @endunless

    <div class="stats">
        <a class="stat tone-warn" href="{{ route('admin.orders.index') }}"><span class="stat-icon">@include('admin.partials.icon', ['name' => 'orders'])</span><span><b>{{ $counts['waiting'] }}</b><span>Not sent to Shiprocket</span></span></a>
        <div class="stat tone-info"><span class="stat-icon">@include('admin.partials.icon', ['name' => 'truck'])</span><span><b>{{ $counts['onTheWay'] }}</b><span>Pending or on the way</span></span></div>
        <div class="stat tone-ok"><span class="stat-icon">@include('admin.partials.icon', ['name' => 'box'])</span><span><b>{{ $counts['delivered'] }}</b><span>Delivered</span></span></div>
        <div class="stat tone-bad"><span class="stat-icon">@include('admin.partials.icon', ['name' => 'returns'])</span><span><b>{{ $counts['rto'] }}</b><span>Returned to us (RTO)</span></span></div>
    </div>
    <div class="stats">
        <div class="stat"><span class="stat-icon">@include('admin.partials.icon', ['name' => 'rupee'])</span><span><b>{{ $charges ? \App\Support\Money::format((int) round($charges)) : '₹0' }}</b><span>Shipping charges, all time</span></span></div>
        <div class="stat"><span class="stat-icon">@include('admin.partials.icon', ['name' => 'calendar'])</span><span><b>{{ $chargesThisMonth ? \App\Support\Money::format((int) round($chargesThisMonth)) : '₹0' }}</b><span>Shipping charges this month</span></span></div>
        <div class="stat tone-accent"><span class="stat-icon">@include('admin.partials.icon', ['name' => 'rupee'])</span><span><b>{{ $codToCollect ? \App\Support\Money::format($codToCollect) : '₹0' }}</b><span>COD still to collect</span></span></div>
        <div class="stat tone-ok"><span class="stat-icon">@include('admin.partials.icon', ['name' => 'rupee'])</span><span><b>{{ $codDelivered ? \App\Support\Money::format($codDelivered) : '₹0' }}</b><span>COD delivered, not marked paid</span></span></div>
    </div>
    <p class="hint" style="margin:-6px 0 20px">Shipping charges are the courier rates saved when a courier was assigned. Shiprocket pays COD money out to your bank account (COD remittance); when it arrives, use "Mark as paid" on the order. Remittance statements and weight disputes are in the Shiprocket dashboard, under Billing.</p>

    <div class="grid2">
        <section class="card">
            <h2>On the way</h2>
            @include('admin.shipping.order-list', ['list' => $onTheWayOrders, 'empty' => 'No parcels on the way.'])
        </section>
        <section class="card">
            <h2>Returned to us (RTO)</h2>
            @include('admin.shipping.order-list', ['list' => $returnedOrders, 'empty' => 'No parcels came back.'])
        </section>
    </div>
@endsection
