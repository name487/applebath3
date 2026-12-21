@extends('admin.layout')

@section('title', 'Dashboard')

@section('content')
    <div class="top">
        <h1>Dashboard</h1>
    </div>

    <div class="stats">
        <a class="stat" href="{{ route('admin.orders.index', ['status' => 'new']) }}"><b>{{ $newOrders }}</b><span>New orders</span></a>
        <a class="stat" href="{{ route('admin.enquiries.index', ['status' => 'new']) }}"><b>{{ $newEnquiries }}</b><span>New enquiries</span></a>
        <a class="stat" href="{{ route('admin.orders.index') }}"><b>{{ $ordersThisMonth }}</b><span>Orders this month</span></a>
        <a class="stat" href="{{ route('admin.products.index') }}"><b>{{ $activeProducts }}</b><span>Products on the website</span></a>
    </div>

    <div class="grid two">
        <section class="card">
            <h2>Latest orders</h2>
            @include('admin.orders.table', ['orders' => $latestOrders, 'compact' => true])
            <p><a href="{{ route('admin.orders.index') }}">All orders →</a></p>
        </section>
        <section class="card">
            <h2>Latest enquiries</h2>
            @include('admin.enquiries.table', ['enquiries' => $latestEnquiries, 'compact' => true])
            <p><a href="{{ route('admin.enquiries.index') }}">All enquiries →</a></p>
        </section>
    </div>
@endsection
